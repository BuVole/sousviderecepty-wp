var IRPP_preview=true;
var IRPP_defaults=settings_data;

function IRPP_changeRelatedBox() {
    if(!IRPP_preview) {
        return;
    }
    if (IRPP_defaults === undefined) {
        return;
    }
    
    var t=IRPP_val('template-template');
    if (t === undefined) {
        return;
    }
    if (!IRPP_defaults[t].hasOwnProperty('borderColorLabel')) {
        return;
    }
    t=IRPP_defaults[t].borderColorLabel;
    jQuery('#template-borderColorLabel').text(t);
    jQuery('#template-custom-borderColorLabel').text(t);

    data=IRPP_aval('template-');
    data=jQuery.extend({
        'action': 'do_action'
        , 'irpp_action': 'ui_box_preview'
        , 'rewritePostsDays': IRPP_val('irpRewritePostsDays')
    }, data);
    //console.log(data);

    var request=jQuery.ajax({
        url: ajaxurl
        , method: "POST"
        , data: data
        , dataType: "html"
    });

    request.done(function(html) {
        jQuery("#relatedBoxExample").html(html);
    });
}

(function() {
    
    jQuery(function() {
        function IRPP_changeTheme() {
            IRPP_preview=false;
            t=IRPP_val('template-template');
            tname = t;
            t=IRPP_defaults[t];

            data = {
                'action': 'do_action'
                , 'irpp_action': 'get_box_style'
                , 'name': tname
            };
            
            var ajaxCalls = 0;

            ajaxCalls++;
            var request=jQuery.ajax({
                url: ajaxurl
                , method: "POST"
                , data: data
                , dataType: "html"
            });
            request.done(function(style) {
                style = IRPP_pretty_print(style);
                IRPP_ace_set_text(style);
                var $hidden = jQuery('#template-customStyle');
                $hidden.val(style);
                if (ajaxCalls > 0) {
                    ajaxCalls--;
                }
                if (ajaxCalls == 0) {
                    IRPP_preview = true;
                    IRPP_changeRelatedBox();
                }
            });

            jQuery.each(t, function(k,v) {
                if (IRPP_stripos(k, 'color')!==false) {
                    if (IRPP_stripos(k, 'label')===false) {
                        var $k=jQuery('[name=template-'+k+']');
                        $k.val(v).trigger("change");
                        // update the custom color also
                        $k2=jQuery('[name=template-custom-'+k+']');
                        if ( k === 'boxColor' && (tname === 'Ruby' || tname === 'Shock') ) {
                            data = {
                                'action': 'do_action'
                                , 'irpp_action': 'hover_color'
                                , 'color': v
                            };
                        
                            ajaxCalls++;
                            var request=jQuery.ajax({
                                url: ajaxurl
                                , method: "POST"
                                , data: data
                                , dataType: "html"
                            });
                        
                            request.done(function(color) {
                                $k2=jQuery('[name=template-custom-boxColor]');
                                $k2.val(v+';'+color).trigger('change');
                                if (ajaxCalls > 0) {
                                    ajaxCalls--;
                                }
                                if (ajaxCalls == 0) {
                                    IRPP_preview=true;
                                    IRPP_changeRelatedBox();
                                }
                            });
                        } else if ( k === 'borderColor' && (tname === 'Button' || tname === 'Shock') ) {
                            data = {
                                'action': 'do_action'
                                , 'irpp_action': 'hover_color'
                                , 'color': v
                            };
                        
                            ajaxCalls++;
                            var request=jQuery.ajax({
                                url: ajaxurl
                                , method: "POST"
                                , data: data
                                , dataType: "html"
                            });
                        
                            request.done(function(color) {
                                $k2=jQuery('[name=template-custom-borderColor]');
                                $k2.val(v+';'+color).trigger('change');
                                if (ajaxCalls > 0) {
                                    ajaxCalls--;
                                }
                                if (ajaxCalls==0) {
                                    IRPP_preview=true;
                                    IRPP_changeRelatedBox();
                                }
                            });
                        } else {
                            $k2.val(v).trigger("change");
                        }
                    }
                }
            });

            if (ajaxCalls == 0) {
                IRPP_preview = true;
            }
        }
        
        var array=['irpRewritePostsDays', 'irpRewritePostsInBoxCount', 'irpRewriteBoxesCount'];
        for(i=0; i<array.length; i++) {
            if(jQuery('[name='+array[i]+']').length>0) {
                jQuery('[name='+array[i]+']').change(function() {
                    IRPP_changeRelatedBox();
                });
            }
        }

        jQuery("[name^='template-']").change(function() {
            var $self=jQuery(this);
            var name=$self.attr('name');
            if(name=='template-template') {
                IRPP_changeTheme();
            }
            IRPP_changeRelatedBox();
        });
        
        IRPP_changeRelatedBox();
    
        jQuery('.irppLineTags').select2({
            placeholder: "Type here..."
            , theme: "classic"
            , width: '550px'
        });
    });
})();