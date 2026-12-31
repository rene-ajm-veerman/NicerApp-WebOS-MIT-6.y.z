<?php
/**
 * Caches title, description and thumbnail of every YouTube <iframe>
 * found in the comments of one page, on disk and in CouchDB.
 */
class naYoutubeVideos
{
    private $cdb;
    private string $comments;
    private string $videos;
    private string $dir;
    private string $web;

    public function __construct()
    {
        global $naWebOS;
        $db = $naWebOS->dbsAdmin->findConnection('couchdb');
        $this->cdb      = $db->cdb;
        $this->comments = $db->dataSetName('cms_comments');
        $this->videos   = $db->dataSetName('diary_videos');
        $this->dir = str_replace('/domainConfig', '', $naWebOS->domainPath)
            . '/siteData/' . $naWebOS->domain . '/youtube';
        $this->web = '/siteData/' . $naWebOS->domain . '/youtube';
    }

    /** video IDs from visible comments only, newest first */
    public function collectIDs(string $rootItemJSON): array
    {
        $this->cdb->setDatabase($this->comments, false);
        $rows = [];
        $bookmark = null;
        do {
            $q = ['selector' => ['rootItemJSON' => $rootItemJSON],
                  'fields' => ['msgHTML', 'hidden', 'categories', 'clientDatetime'], 'limit' => 200];
            if ($bookmark) $q['bookmark'] = $bookmark;
            $body = $this->cdb->find($q)->body;
            $docs = $body->docs ?? [];
            foreach ($docs as $d) $rows[] = json_decode(json_encode($d), true);
            $bookmark = $body->bookmark ?? null;
        } while (count($docs) === 200 && $bookmark);

        global $naWebOS;
        $naWebOS->comments->applyHiddenCategories($rows, $this->cdb);
        usort($rows, fn($a, $b) => ($b['clientDatetime'] ?? 0) <=> ($a['clientDatetime'] ?? 0));

        $re = '~<iframe\b[^>]*?\ssrc\s*=\s*["\'](?:https?:)?//(?:www\.)?youtube(?:-nocookie)?\.com/embed/(?!videoseries)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~i';
        $ids = [];
        foreach ($rows as $r) {
            if (!empty($r['hidden'])) continue;
            if (preg_match_all($re, $r['msgHTML'] ?? '', $m)) {
                foreach ($m[1] as $id) $ids[$id] = true;
            }
        }
        return array_map('strval', array_keys($ids));
    }

    /** returns cached videos, fetching at most $batch uncached ones per call */
    public function sync(string $rootItemJSON, int $batch = 5): array
    {
        $ids = $this->collectIDs($rootItemJSON);
        $this->cdb->setDatabase($this->videos, true);
        $out = [];
        $remaining = 0;
        foreach ($ids as $id) {
            $doc = null;
            try { $doc = json_decode(json_encode($this->cdb->get($id)->body), true); }
            catch (Throwable $e) { /* not cached yet */ }

            $stale = !$doc || (empty($doc['ok']) && time() - ($doc['fetched'] ?? 0) > 86400);
            if ($stale) {
                if ($batch > 0) {
                    $batch--;
                    $doc = $this->store($id, $doc['_rev'] ?? null);
                } else {
                    $remaining++;
                    continue;
                }
            }
            if (!empty($doc['ok'])) {
                unset($doc['_rev'], $doc['ok']);
                $out[] = $doc;
            }
        }
        return ['ok' => true, 'videos' => $out, 'remaining' => $remaining];
    }

    private function store(string $id, ?string $rev): array
    {
        $doc = ['_id' => $id, 'fetched' => time(), 'ok' => false];
        $watch = 'https://www.youtube.com/watch?v=' . $id;

        // oEmbed: official, no key, gives title and channel
        $o = json_decode($this->http('https://www.youtube.com/oembed?format=json&url=' . rawurlencode($watch)), true);
        if ($o) {
            $doc['ok'] = true;
            $doc['title'] = $o['title'] ?? $id;
            $doc['channel'] = $o['author_name'] ?? '';
            $doc['description'] = $this->description($id);

            if (!is_dir($this->dir . "/$id")) mkdir($this->dir . "/$id", 0775, true);
            foreach (['maxresdefault', 'hqdefault'] as $size) {
                $img = $this->http("https://i.ytimg.com/vi/$id/$size.jpg");
                if ($img !== '' && file_put_contents($this->dir . "/$id/thumb.jpg", $img)) {
                    $doc['thumb'] = $this->web . "/$id/thumb.jpg";
                    break;
                }
            }
            file_put_contents($this->dir . "/$id/meta.json",
                json_encode($doc, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        if ($rev) $doc['_rev'] = $rev;
        try { $this->cdb->put($id, $doc); }
        catch (Throwable $e) { error_log('naYoutubeVideos: ' . $e->getMessage()); }
        return $doc;
    }

    /** Data API if YOUTUBE_API_KEY is set, else read it from the watch page */
    private function description(string $id): string
    {
        if ($key = getenv('YOUTUBE_API_KEY')) {
            $j = json_decode($this->http("https://www.googleapis.com/youtube/v3/videos?part=snippet&id=$id&key=" . rawurlencode($key)), true);
            if (isset($j['items'][0])) return $j['items'][0]['snippet']['description'] ?? '';
        }
        $html = $this->http('https://www.youtube.com/watch?v=' . $id);
        if (preg_match('~"shortDescription":("(?:[^"\\\\]|\\\\.)*+")~', $html, $m)) {
            return (string)json_decode($m[1]);
        }
        return '';
    }

    private function http(string $url): string
    {
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 10, CURLOPT_USERAGENT => 'Mozilla/5.0 NicerAppWebOS',
            CURLOPT_HTTPHEADER => ['Accept-Language: en', 'Cookie: SOCS=CAI'],
        ]);
        $r = curl_exec($c);
        $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
        //curl_close($c);
        return ($code === 200 && is_string($r)) ? $r : '';
    }
}
