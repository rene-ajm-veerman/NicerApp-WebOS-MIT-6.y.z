// 'Comments' | 'Audio' tabpages in #siteToolbarRight, for hisDiary only.
// The Audio pane is a sibling of .vividDialogContent, so toolbar rebuilds don't stop playback.
$(function () {
    if (!/\/in\/hisDiary/.test(location.pathname)) return;
    const url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_syncYoutubeVideos.php';
    let busy = false;

    $('head').append(`<style>
    #naTabs { position:absolute; top:4px; left:8px; right:8px; z-index:5; display:flex; gap:4px; }
    #naTabs button { flex:1; cursor:pointer; color:#eee; background:rgba(30,60,100,.55); border:1px solid rgba(120,180,255,.45); border-radius:8px; padding:4px; }
    #naTabs button.sel { background:rgba(50,100,160,.95); color:lime; }
    #naAudio { position:absolute; top:40px; bottom:8px; left:8px; right:8px; z-index:4; overflow-y:auto; color:#eee; display:none; }
    #siteToolbarRight.naTabbed > .vividDialogContent { margin-top:36px; height:calc(100% - 36px) !important; }
    #siteToolbarRight.naAudioOn > .vividDialogContent { visibility:hidden; }
    #siteToolbarRight.naAudioOn > #naAudio { display:block; }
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
        }).fail(function (e) {
            busy = false;
            $('#naAudioStatus').text('Could not load videos. Click the Audio tab to retry.'+e.responseText);
        });
    }

    const wait = setInterval(function () {
        const $tb = $('#siteToolbarRight');
        if (!$tb.children('.vividDialogContent').length) return;
        clearInterval(wait);
        const $tabs = $('<div id="naTabs"><button type="button" class="sel">Comments</button><button type="button">Audio</button></div>');
        $tb.addClass('naTabbed').append($tabs, '<div id="naAudio" class="vividScrollpane"><div id="naAudioStatus"></div><div id="naAudioList"></div></div>');
        $tabs.on('click', 'button', function (e) {
            e.stopPropagation();
            const audio = $(this).index() === 1;
            $(this).addClass('sel').siblings().removeClass('sel');
            $tb.toggleClass('naAudioOn', audio);
            if (audio) sync();
        });
    }, 250);
});
