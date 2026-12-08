//IntellyWP
jQuery('.wrap .updated.fade').remove();
jQuery('.woocommerce-message').remove();
jQuery('.error').remove();
jQuery('.info').remove();
jQuery('.update-nag').remove();

jQuery(function() {
    "use strict";
    //WooCommerce errors
    var removeWooUpdateTheme = setInterval(function () {
        if (jQuery('.wrap .updated.fade').length > 0) {
            jQuery('.wrap .updated.fade').remove();
            clearInterval(removeWooUpdateTheme);
        }
    }, 100);
    var removeWooMessage = setInterval(function () {
        if (jQuery('.woocommerce-message').length > 0) {
            jQuery('.woocommerce-message').remove();
            clearInterval(removeWooMessage);
        }
    }, 100);

    jQuery('.wrap .updated.fade').remove();
    jQuery('.woocommerce-message').remove();
    jQuery('.error').remove();
    jQuery('.info').remove();
    jQuery('.update-nag').remove();
});

function IRPP_stripos(haystack, needle, offset) {
    //  discuss at: http://phpjs.org/functions/stripos/
    // original by: Martijn Wieringa
    //  revised by: Onno Marsman
    //   example 1: stripos('ABC', 'a');
    //   returns 1: 0

    var haystack = (haystack + '').toLowerCase();
    var needle = (needle + '').toLowerCase();
    var index = 0;

    if ((index = haystack.indexOf(needle, offset)) !== -1) {
        return index;
    }
    return false;
}
function IRPP_val(name) {
    return jQuery('[name='+name+']').val();
}
function IRPP_check(name) {
    return (jQuery('[name='+name+']').is(':checked') ? 1 : 0);
}
function IRPP_radio(name) {
    return (jQuery('[name='+name+']:checked').val());
}
function IRPP_visible(name, visible) {
    if(visible) {
        jQuery(name).hide();
    } else {
        jQuery(name).show();
    }
}
function IRPP_aval(name) {
    var data={};
    jQuery("[name^='"+name+"']").each(function(i,v) {
        var $this=jQuery(this);
        var k=$this.attr('name');
        var v=$this.val();
        if($this.attr('type')=='checkbox') {
            v=IRPP_check(k);
        } else if($this.attr('type')=='radio') {
            v=IRPP_radio(k);
        }
        data[k]=v;
    });
    //console.log(data);
    return data;
}
function IRPP_formatColorOption(option) {
    if (!option.id) {
        return option.text;
    }

    var color=jQuery(option.element).css('background-color');
    var font=jQuery(option.element).css('color');
    var $option = jQuery('<div></div>')
        .html(option.text)
        .css('background-color', color)
        .css('color', font)
        .addClass('irppColorSelectItem');
    return $option;
}
function IRPP_hideShow(v) {
    var $source = jQuery(v);
    if ($source.attr('irpp-hideIfTrue') && $source.attr('irpp-hideShow')) {
        var $destination = jQuery('[name=' + $source.attr('irpp-hideShow') + ']');
        if ($destination.length == 0) {
            $destination = jQuery('#' + $source.attr('irpp-hideShow'));
        }
        if ($destination.length > 0) {
            var isChecked = $source.is(":checked");
            var isRadio = $source.attr('type') == 'radio';
            if ( isRadio && !isChecked ) {
                return;
            }
            var hideIfTrue = ($source.attr('irpp-hideIfTrue').toLowerCase() == 'true');
            var hide = false;
            if (isChecked) {
                if (hideIfTrue) {
                    hide = true;
                } else {
                    hide = false;
                }
            } else {
                if (hideIfTrue) {
                    hide = false;
                } else {
                    hide = true;
                }
            }

            if (hide) {
                $destination.hide();
            } else {
                $destination.show();
            }

            var $destination2 = jQuery('[name=' + $source.attr('irpp-hideShow2') + ']');
            if ( $destination2.length > 0 ) {
                if (hide) {
                    $destination2.hide();
                } else {
                    $destination2.show();
                }
            }

            var $destination_else = jQuery('[name=' + $source.attr('irpp-hideShow-else') + ']');
            if ($destination_else.length > 0) {
                if (hide) {
                    $destination_else.show();
                } else {
                    $destination_else.hide();
                }
            }

            className = $destination.attr('class');
            if (className != undefined && !hide) {
                if (className == 'template-design') {
                    $destId = $destination.attr('id');
                    jQuery('.template-design').each(function () {
                        var $this = jQuery(this);
                        if ($this.attr('id') != $destId) {
                            $this.hide();
                        }
                    });
                }
            }
        }
    }
}

jQuery(function() {
    jQuery(".irpp-hideShow").click(function () {
        IRPP_hideShow(this);
    });
    jQuery(".irpp-hideShow").each(function () {
        IRPP_hideShow(this);
    });

    if(jQuery(".irppTags").length>0) {
        jQuery(".irppTags").select2({
            placeholder: "Type here..."
            , theme: "classic"
            , width: '300px'
        });
    }

    if(jQuery(".irppColorSelect").length>0) {
        jQuery(".irppColorSelect").select2({
            placeholder: "Type here..."
            , theme: "classic"
            , width: '300px'
            , templateResult: IRPP_formatColorOption
            , templateSelection: IRPP_formatColorOption
            , escapeMarkup: function(m) {
                return m;
            }
        });
    }
    if(jQuery('.irpp-help').qtip) {

        jQuery.browser = {};
        (function () {
        jQuery.browser.msie = false;
        jQuery.browser.version = 0;
        if (navigator.userAgent.match(/MSIE ([0-9]+)\./)) {
        jQuery.browser.msie = true;
        jQuery.browser.version = RegExp.$1;
        }
        })();

        jQuery('.irpp-help').qtip({
            position: {
                corner: {
                    target: 'topMiddle',
                    tooltip: 'bottomLeft'
                }
            },
            show: {
                when: {
                    event: 'mouseover'
                }
            },
            hide: {
                fixed: true,
                when: {
                    event: 'mouseout'
                }
            },
            style: {
                tip: 'bottomLeft',
                name: 'green'
            }
        });
    }
});

jQuery(function () {
    jQuery('#btnInsert').click(function () {
        var editor = top.tinymce.activeEditor;
        var postId = parseInt(jQuery('#irpPostId').val());
        var name=jQuery('#select2-chosen-1').text().replace('"', ' ');
        if(name) {
            name='name="'+name+'"';
        }
        if (postId > 0) {
            var code = '[irp posts="' + postId + '" '+name+']';
            editor.insertContent(code);
        }
        editor.windowManager.close();
    });
    jQuery('#btnClose').click(function () {
        var editor = top.tinymce.activeEditor;
        editor.windowManager.close();
    });

    var ajaxurl = 'admin-ajax.php';
    jQuery('#irpPostId').select2({
        ajax: {        
            url: ajaxurl,
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    action: 'irpp_list_posts',
                    irpp_post_type: search_data.post_type,
                    q: params.term,
                    page: params.page
                };
            },
            processResults: function (data) {
                data.page = data.page || 1;
                return {
                    results: data.items,
                    more: false, 
                };
            },
            cache: true
        },
        placeholder: "Type here to search an item...",
        width: '100%'
    });
    
});

jQuery(function() {
    jQuery(".starrr").starrr();
    jQuery('#irpp-rate').on('starrr:change', function(e, value){
        var url='https://wordpress.org/support/plugin/intelly-related-posts/reviews/#postform?rate=5#postform';
        window.open(url);
    });
    jQuery('#rate-box').show();

    !function(d,s,id){var js,fjs=d.getElementsByTagName(s)[0],p=/^http:/.test(d.location)?'http':'https';if(!d.getElementById(id)){js=d.createElement(s);js.id=id;js.src=p+'://platform.twitter.com/widgets.js';fjs.parentNode.insertBefore(js,fjs);}}(document, 'script', 'twitter-wjs');

    var href = jQuery("#irppRedirect").attr("href") || [];
    var done = false;
    if (href.length > 0 && !done) {
        done = true;
        window.location.replace(href);
    }
});


