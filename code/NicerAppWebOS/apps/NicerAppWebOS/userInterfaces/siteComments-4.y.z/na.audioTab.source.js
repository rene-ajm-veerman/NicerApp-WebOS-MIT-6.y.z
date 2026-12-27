// 'Comments' | 'Audio' | 'History' tabpages in #siteToolbarRight, for hisDiary only.
// The Audio pane is a sibling of .vividDialogContent, so toolbar rebuilds don't stop playback.
$(function () {
    if (!/\/in\/hisDiary/.test(location.pathname)) return;
    const url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_syncYoutubeVideos.php';
    let busy = false;
    const visited = new Map(); // comment id => {name, ts}; RAM only, last visit at the end
    let selected = null;       // id of the one selected History item

    // capture phase: the jump-to-comment handler calls stopPropagation()
    document.addEventListener('click', function (e) {
        const item = e.target.closest('.naComments_toolbarSubItem[data-comment-id]'); // submenus get moved to <body>
        // clicks inside History itself don't reorder the list under the mouse
        if (!item || item.closest('#naHistory')) return;
        const id = item.dataset.commentId;
        const $entry = $('#siteComments .naComment_entry').filter(function () {
            return $(this).find('.naComment_id').first().text().trim() === id;
        }).first();
        if (!$entry.length) return;
        const text = sel => $entry.find(sel).first().text().trim();
        visited.delete(id);
        visited.set(id, {
            name : text('.naComment_username') || text('.naComment_clientUsername') || 'Guest',
            ts : text('.naComment_clientDatetime')
        });
    }, true);

    function renderHistory () {
        const $list = $('#naHistoryList').empty();
        [...visited].reverse().forEach(function ([id, v]) {
            $('<div class="naComments_toolbarSubItem">').attr('data-comment-id', id).toggleClass('sel', id === selected).append(
                $('<span class="naComments_subPoster">').text(v.name),
                $('<span class="naComments_subAgo">').html(na.c.relativeTimeAgo(v.ts))
            ).appendTo($list);
        });
        if (!visited.size) $list.text('No visited comments yet.');
    }

    $('head').append(`<style>
    #naTabs { position:absolute; top:4px; left:8px; right:8px; z-index:5; display:flex; gap:4px; }
    #naTabs button { flex:1; cursor:pointer; color:#eee; background:rgba(30,60,100,.55); border:1px solid rgba(120,180,255,.45); border-radius:8px; padding:4px; }
    #naTabs button.sel { background:rgba(50,100,160,.95); color:lime; }
    #naAudio, #naHistory { position:absolute; top:40px; bottom:8px; left:8px; right:8px; z-index:4; overflow-y:auto; color:#eee; display:none; }
    #siteToolbarRight.naTabbed > .vividDialogContent { margin-top:36px; height:calc(100% - 36px) !important; }
    #siteToolbarRight.naAudioOn > .vividDialogContent, #siteToolbarRight.naHistoryOn > .vividDialogContent { visibility:hidden; }
    #siteToolbarRight.naAudioOn > #naAudio, #siteToolbarRight.naHistoryOn > #naHistory { display:block; }
    #naHistoryClear { cursor:pointer; margin-bottom:8px; background:rgba(0,100,0,0.5);color:white; padding:10px;border-radius:10px;}
    #naHistoryList .naComments_toolbarSubItem { cursor:pointer; margin:10px; border-radius:10px; background:rgba(30,60,100,.55); }
    #naHistoryList .naComments_toolbarSubItem.sel { background:rgba(50,100,160,.75); }
    #naHistoryList .sel span { color:lime; }
    .naVideo { margin-bottom:12px; }
    .naVideo img, .naVideo iframe { width:100%; aspect-ratio:16/9; object-fit:cover; border:0; cursor:pointer; }
    .naVideo p { white-space:pre-wrap; overflow-wrap:anywhere; max-height:200px; overflow-y:auto; font-size:.85em; }
    </style>`);

    function render (videos) {
        const $list = $('#naAudioList');
        videos.forEach(function (v) {
            if (document.getElementById('naVideo_' + v._id)) return;
            const $v = $('<div class="naVideo">').attr('id', 'naVideo_' + v._id);
            const $img = $('<img loading="lazy">').attr({ src : v.thumb, alt : v.title }).on('click', function () {
                $('<iframe allow="autoplay; encrypted-media" allowfullscreen>')
                    .attr('src', 'https://www.youtube-nocookie.com/embed/' + v._id + '?autoplay=1')
                    .replaceAll(this);
            });
            $v.append($img, $('<b>').text(v.title), $('<div>').text(v.channel));
            if (v.description) $v.append($('<details>').append($('<summary>').text('Description'), $('<p>').text(v.description)));
            $list.append($v);
        });
    }

    function sync () {
        if (busy) return;
        busy = true;
        $('#naAudioStatus').text('Loading…');
        $.post(url, {
            rootItemJSON : JSON.stringify({ url : location.href.replace(/#.*$/, '').replace(location.search, '') + location.search })
        }, null, 'json').done(function (res) {
            busy = false;
            render(res.videos || []);
            if (res.remaining > 0) return sync();
            $('#naAudioStatus').text($('.naVideo').length ? '' : 'No videos found.');
        }).fail(function () {
            busy = false;
            $('#naAudioStatus').text('Could not load videos. Click the Audio tab to retry.');
        });
    }

    const wait = setInterval(function () {
        const $tb = $('#siteToolbarRight');
        if (!$tb.children('.vividDialogContent').length) return;
        clearInterval(wait);
        const $tabs = $('<div id="naTabs"><button type="button" class="sel">Comments</button><button type="button">Audio</button><button type="button">History</button></div>');
        $tb.addClass('naTabbed').append($tabs, '<div id="naAudio" class="vividScrollpane"><div id="naAudioStatus"></div><div id="naAudioList"></div></div>',
            '<div id="naHistory"><button type="button" id="naHistoryClear">Clear list</button><div id="naHistoryList"></div></div>');
        $('#naHistoryList').on('click', '.naComments_toolbarSubItem', function () {
            selected = this.getAttribute('data-comment-id');
            $(this).addClass('sel').siblings().removeClass('sel');
        });
        $('#naHistoryClear').on('click', function (e) {
            e.stopPropagation();
            visited.clear();
            selected = null;
            renderHistory();
        });
        $tabs.on('click', 'button', function (e) {
            e.stopPropagation();
            const tab = $(this).index();
            $(this).addClass('sel').siblings().removeClass('sel');
            $tb.toggleClass('naAudioOn', tab === 1).toggleClass('naHistoryOn', tab === 2);
            if (tab === 1) sync();
            if (tab === 2) renderHistory();
        });
    }, 250);
});
