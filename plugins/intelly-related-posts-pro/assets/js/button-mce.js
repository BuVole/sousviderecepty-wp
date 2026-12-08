(function() {
    tinymce.PluginManager.add('irpp_mce_button', function(editor, url) {
        editor.addButton('irpp_mce_button', {
            title: 'Inline Related Posts PRO'
            , type: 'menubutton'
            , icon: 'icon irpp-own-icon'
            , image : url+'/../images/repeat.png'
            , menu: [
                {
                    text: 'Inline Related Post'
                    , onclick: function() {
                        var code='[irp]';
                        editor.insertContent(code);
                    }
                }
                , {
                    text: 'Custom Related Post'
                    , onclick: function() {
                        editor.windowManager.open({
                            title: 'Choose a post'
                            , width: 350
                            , height: 410
                            , file: ajaxurl+'?action=do_action&irpp_action=ui_button_editor&irpp_post_type=post'
                            , inline: 1
                            , resizable: false
                        });
                    }
                }
                , {
                    text: 'Custom Related Page'
                    , onclick: function() {
                        editor.windowManager.open({
                            title: 'Choose a page'
                            , width: 350
                            , height: 410
                            , file: ajaxurl+'?action=do_action&irpp_action=ui_button_editor&irpp_post_type=page'
                            , inline: 1
                            , resizable: false
                        });
                    }
                }
           ]
        });
    });
})();