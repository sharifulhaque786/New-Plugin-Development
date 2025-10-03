jQuery(document).ready(function($){

    var typingTimer;
    $('#ai-seo-title-search').on('keyup', function(){
        clearTimeout(typingTimer);
        var query = $(this).val();
        typingTimer = setTimeout(function(){
            $.post(AI_SEO_Title.ajaxurl,{action:'ai_seo_search',search:query},function(response){
                $('#ai-seo-title-results').html(response);
            });
        }, 300);
    });

    $('#ai-seo-title-results').on('click', '.generate-title', function(){
        var row = $(this).closest('tr');
        var post_id = row.data('post-id');
        var ai_cell = row.find('.ai-title');
        ai_cell.text('Generating...');
        $.post(AI_SEO_Title.ajaxurl,{action:'generate_ai_seo_title',post_id:post_id},function(response){
            ai_cell.text(response);
        });
    });

    $('#ai-seo-title-results').on('click', '.replace-title', function(){
        var row = $(this).closest('tr');
        var post_id = row.data('post-id');
        var ai_title = row.find('.ai-title').text();
        if(ai_title=='') return alert('Generate AI title first');
        $.post(AI_SEO_Title.ajaxurl,{action:'replace_yoast_title',post_id:post_id,new_title:ai_title},function(){
            row.find('.yoast-title').text(ai_title);
            alert('Yoast title replaced!');
        });
    });

    $('#ai-seo-title-results').on('click', '.save-title', function(){
        var row = $(this).closest('tr');
        var post_id = row.data('post-id');
        var ai_title = row.find('.ai-title').text();
        var replace_post_title = row.find('.replace-post-title').is(':checked') ? 1 : 0;
        if(ai_title=='') return alert('Generate AI title first');
        $.post(AI_SEO_Title.ajaxurl,{
            action:'save_ai_title',
            post_id:post_id,
            new_title:ai_title,
            replace_post_title:replace_post_title
        },function(){
            row.find('.yoast-title').text(ai_title);
            if(replace_post_title) row.find('td:nth-child(2)').text(ai_title);
            alert('Saved successfully!');
        });
    });

});
