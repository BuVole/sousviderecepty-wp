<?php
function irpp_ui_tracking($override=FALSE) {
    global $irpp;
    if(!$irpp->License->hasPremium()) {
        return;
    }

    $track=$irpp->Utils->qs('track', '');
    if($track!='') {
        $track=intval($track);
        $irpp->Options->setTrackingEnable($track);
        $irpp->Tracking->sendTracking(TRUE);
    }

    $uri=IRPP_TAB_SETTINGS_URI.'&track=';
    if($irpp->Options->isTrackingEnable()) {
        if($override) {
            $uri.='0';
            $irpp->Options->pushSuccessMessage('EnableAllowTrackingNotice', $uri);
        }
    } else {
        $uri.='1';
        $irpp->Options->pushWarningMessage('DisableAllowTrackingNotice', $uri);
    }
    $irpp->Options->writeMessages();
}
function irpp_io_first_time() {
    global $irpp;
    if($irpp->Options->isShowActivationNotice()) {
        $irpp->Options->pushSuccessMessage('FirstTimeActivation');
        $irpp->Options->writeMessages();
        $irpp->Options->setShowActivationNotice(FALSE);
    }
}
function irpp_ui_box_preview() {
    global $irpp;

    $count=$irpp->Options->getRewritePostsInBoxCount();
    $count=$irpp->Utils->iqs('rewritePostsInBoxCount', $count);
    $args=array(
        'orderby'=>'rand'
        , 'numberposts'=>$count
    );

    $days=$irpp->Options->getRewritePostsDays();
    $days=$irpp->Utils->iqs('rewritePostsDays', $days);
    if($days>0) {
        $args['date_query'] = array(
            'column' => 'post_date'
            , 'after' => '- '.$days.' days'
        );
    }
    $posts=get_posts($args);
    $ids=array();
    foreach($posts as $p) {
        $ids[]=$p->ID;
    }
    if(count($ids)==0) {
        echo "<b>";
        $irpp->Lang->P("No posts available. Check settings and try again.");
        echo "</b>";
        die();
    }

    $defaults=$irpp->Options->getTemplateStyle();
    $args=$irpp->Utils->aqs('template-', $defaults);
    $args['includeCss']=TRUE;
    $args['preview']=TRUE;
    $box=irpp_ui_get_box($ids, $args);
    echo wp_kses($box, $irpp->Utils->kses_allowed_html(), array('http', 'https', 'javascript') );
    die();
}
function irpp_ui_settings() {
    global $irpp;
    irpp_ui_tracking(FALSE);

    $irpp->Utils->load_related_box_script();

    $c=wp_count_posts()->publish;
    $t=$irpp->Options->getMaxExecutionTime();
    if($t>0) {?>
        <p style="width:auto; font-style: italic;"><?php $irpp->Lang->P('PreviewSectionMaxTime', $t, $c)?></p>
    <?php }
	
    $irpp->Form->LicenseKeyPopup();
	
    $irpp->Form->prefix='Settings';
    $irpp->Form->helps = FALSE;
    $irpp->Form->formStarts();
    $irpp->Form->p('LicenseSection');
    $irpp->Form->text('key', $irpp->Options->getLicenseKey());

    if($irpp->License->hasPremium() && $irpp->Check->nonce('irpp_settings')
        && $irpp->Utils->iqs('onlyLicense',0)==0) {

        $irpp->Options->resetMaxExecutionTime();
        $irpp->Options->setActive($irpp->Utils->iqs('irpActive'));

        $defaults=array(
            'hasShadow'=>0
            , 'hasPoweredBy'=>0
        );

        $template=$irpp->Utils->aqs('template-', $defaults);
        $irpp->Options->setTemplateStyle($template);

        $irpp->Options->setMarginTop($irpp->Utils->qs('marginTop', '0em'));
        $irpp->Options->setMarginBottom($irpp->Utils->qs('marginBottom', '1em'));

        $irpp->Options->setRewriteActive($irpp->Utils->iqs('irpRewriteActive'));
        $irpp->Options->setRewriteBoxesCount($irpp->Utils->iqs('irpRewriteBoxesCount', 1));
        $irpp->Options->setRewritePostsDays($irpp->Utils->iqs('irpRewritePostsDays', 0));
        $irpp->Options->setRewriteThreshold($irpp->Utils->iqs('irpRewriteThreshold', 300));
        $irpp->Options->setHookPriority($irpp->Utils->iqs('irpHookPriority', 99999));
        $irpp->Options->setClassDivExclude($irpp->Utils->qs('irpClassDivExclude', ''));
        $irpp->Options->setRewriteAtEnd($irpp->Utils->iqs('irpRewriteAtEnd'));
        $irpp->Options->setStatisticsEnabled($irpp->Utils->iqs('irpStatisticsEnabled'));
        $irpp->Options->setRewriteStaticLinks($irpp->Utils->iqs('irpRewriteStaticLinks'));
        $irpp->Options->setPlaceInsideSpanElements($irpp->Utils->iqs('irpPlaceInsideSpanElements'));
        $irpp->Options->setDoNotIncludeCssInBox($irpp->Utils->iqs('irpDoNotIncludeCssInBox'));

        $irpp->Options->setEngineSearch($irpp->Utils->iqs('irpEngineSearch', IRPP_ENGINE_SEARCH_CATEGORIES_TAGS));

        $options = $irpp->Options->getRewritePostTypes();
        foreach ($options as $k => $template) {
            $template = intval($irpp->Utils->qs('irpRewritePostType_' . $k, 0));
            $options[$k] = $template;
        }
        $irpp->Options->setRewritePostTypes($options);

        $options = $irpp->Options->getMetaboxPostTypes();
        foreach ($options as $k => $template) {
            $template = intval($irpp->Utils->qs('metabox_' . $k, 0));
            $options[$k] = $template;
        }
        $irpp->Options->setMetaboxPostTypes($options);

        $val = $irpp->Utils->iqs('irpExcludeCategories');
        if ($val == 1) {
            $list = $irpp->Utils->getTextArray('irpp-exclude-cats');
            $irpp->Options->setExcludedCategories($list);
        } else {
            $irpp->Options->setExcludedCategories([]);
        }
        $val = $irpp->Utils->iqs('irpExcludeTags');
        if ($val == 1) {
            $list = $irpp->Utils->getTextArray('irpp-exclude-tags');
            $irpp->Options->setExcludedTags($list);
        } else {
            $irpp->Options->setExcludedTags([]);
        }
    }

    if($irpp->License->hasPremium()) {
        $irpp->Form->p('GeneralSection');
        $args=array(
            'class'=>'irpp-hideShow irpp-checkbox'
            , 'irpp-hideIfTrue'=>'false'
            , 'irpp-hideShow'=>'irpp-active-box'
        );
        $irpp->Form->checkbox('irpActive', $irpp->Options->isActive(), 1, $args);
        $args=array(
            'id'=>'irpp-active-box'
            , 'name'=>'irpp-active-box'
            , 'style'=>'margin-top:10px;'
        );
        $irpp->Form->divStarts($args);
        {
            $prefix='template-';

            $design1 = array(
                'class' => 'irpp-hideShow irpp-checkbox',
                'irpp-hideIfTrue' => 'false',
                'id' => 'design1',
                'label' => $irpp->Form->prefix.'.design1',
                'irpp-hideShow' => 'irpp-design1-box',
                'irpp-hideShow2' => 'irpp-not-design3-box'
            );
            
            $design2 = array(
                'class' => 'irpp-hideShow irpp-checkbox',
                'irpp-hideIfTrue' => 'false',
                'id' => 'design2',
                'label' => $irpp->Form->prefix.'.design2',
                'irpp-hideShow' => 'irpp-design2-box',
                'irpp-hideShow2' => 'irpp-not-design3-box'
            );
            
            $design3 = array(
                'class' => 'irpp-hideShow irpp-checkbox',
                'irpp-hideIfTrue' => 'false',
                'id' => 'design3',
                'label' => $irpp->Form->prefix.'.design3',
                'irpp-hideShow' => 'irpp-design3-box',
                'irpp-hideShow-else' => 'irpp-not-design3-box'
            );

            $template=$irpp->Options->getTemplateStyle();
            $irpp->Form->text($prefix.'ctaText', $irpp->Utils->get($template, 'ctaText'));
            $options=$irpp->HtmlTemplate->getTemplatesNames();
            $irpp->Form->select($prefix.'template', $irpp->Utils->get($template, 'template'), $options);

            $not_design3=array(
                'id'=>'irpp-not-design3-box'
                , 'name'=>'irpp-not-design3-box'
                , 'style'=>'margin-top:10px;'
            );
            $irpp->Form->divStarts($not_design3);
            {
                $irpp->Form->number($prefix.'boxOpacity', $irpp->Utils->get($template, 'boxOpacity'));
                $irpp->Form->text('marginTop', $irpp->Options->getMarginTop());
                $irpp->Form->text('marginBottom', $irpp->Options->getMarginBottom());
            }
            $irpp->Form->divEnds();

            $array=array('ctaTextColor', 'postTitleColor', 'boxColor', 'borderColor');
            $blanks=array('(Default)', '(Default)', '(Trasparent)', '(Without)');
            $irpp->Form->p('LinkBoxColors');

            $current_design = $irpp->Utils->iget($template, 'design');
            if ( empty($current_design) ) {
                $customColors = $irpp->Utils->iget($template, 'customColors');
                if ( $customColors ) {
                    $current_design = 2;
                } else {
                    $current_design = 1;
                }
            }

            $irpp->Form->radio('template-design', $current_design, 1/*design1*/, $design1);
            $irpp->Form->radio('template-design', $current_design, 2/*design2*/, $design2);
            $irpp->Form->radio('template-design', $current_design, 3/*design3*/, $design3);

            $irpp->Form->newline();

            $design1Div = array(
                'id'=>'irpp-design1-box'
                ,'class' => 'template-design'
                , 'name'=>'irpp-design1-box'
                , 'style'=>'margin-top:10px;'
            );
            $design2Div = array(
                'id'=>'irpp-design2-box'
                ,'class' => 'template-design'
                , 'name'=>'irpp-design2-box'
                , 'style'=>'margin-top:10px;'
            );
            $design3Div = array(
                'id'=>'irpp-design3-box'
                ,'class' => 'template-design'
                , 'name'=>'irpp-design3-box'
                , 'style'=>'margin-top:10px;'
            );

            $irpp->Form->p('');

            $args=array(
                'class' => 'irpp-hideShow irpp-checkbox',
                'irpp-hideIfTrue' => 'false',
                'irpp-hideShow' => 'irpp-custom-color-box'
            );
            for($i=0; $i<count($array); $i++) {
                $k=$array[$i];
                $v=$blanks[$i];

                $irpp->Form->divStarts($design2Div);
                {
                    $pair = $irpp->Utils->get($template, 'custom-'.$k);
                    $v = $irpp->Options->getCustomColor($pair);
                    $hover = $irpp->Options->getCustomHoverColor($pair);
                    
                    if ( empty($v) ) {
                        $v = $irpp->Utils->get($template, $k); 
                    }

                    if ( empty($hover) ) {
                        $hover = $irpp->Options->getHoverColor($v);
                    }
                    
                    $name = $template['template'];
                    if ($name == 'Button') {
                        if ($k != 'borderColor') {
                            $hover = '';
                        }
                    } elseif ($name == 'Ruby') {
                        if ($k != 'boxColor') {
                            $hover = '';
                        }
                    } elseif ($name == 'Shock') {
                        if ($k != 'boxColor' && $k != 'borderColor') {
                            $hover = '';
                        }
                    } else {
                        $hover = '';
                    }

                    if ($hover != '') {
                        $c = $v . ';' . $hover;
                    } else {
                        $c = $v;
                    }
                    $irpp->Form->text($prefix.'custom-'.$k, $c);
                }
                $irpp->Form->divEnds();
                $irpp->Form->divStarts($design1Div);
                {
                    $colors=$irpp->Options->getColors($v);
                    $v=$irpp->Utils->get($template, $k);
                    $v=$irpp->Options->getColor($v);
                    $irpp->Form->colorSelect($prefix.$k, $v, $colors);
                }
                $irpp->Form->divEnds();
            }

            // CSS Template Editor
            $irpp->Form->divStarts($design3Div);
            $name                 = $irpp->Utils->get($template, 'template');
            $def                  = $irpp->Options->getTemplateStyle();
            $options              = $irpp->Utils->parseArgs(array(), $def);
            $options['hasShadow'] = $irpp->Utils->iget($template, 'hasShadow');
            $customStyle          = $irpp->Utils->get($template, 'customStyle');
            $style                = '';
            if ( empty($customStyle) ) {
                $options['returnStyle'] = true;
                $style = $irpp->HtmlTemplate->html($name, $def, $options);
            } else {
                $customStyle = str_replace('\\', '', $customStyle);
                $style       = $customStyle;
            }
            $tag = 'template-customStyle';
            $text[$tag] = $style;
            $irpp->Form->editor($tag, $text);
            $irpp->Form->divEnds();

            $irpp->Form->p('');
            $irpp->Form->divStarts($not_design3);
            {
                $irpp->Form->checkbox($prefix.'hasShadow', $irpp->Utils->iget($template, 'hasShadow'));
            }
            $irpp->Form->divEnds();

            $irpp->Form->checkbox($prefix.'hasPoweredBy', $irpp->Utils->iget($template, 'hasPoweredBy'));
            ?>
            <div style="padding-left:10px; padding-right:10px; border:1px dashed #444444; max-width:750px;">
                <?php $irpp->Form->p('PreviewSection'); ?>
                <p id="relatedBoxExample" style="width:auto;"></p>
            </div>
            <?php
            $irpp->Form->p('RewriteSection');
            $args=array(
                'class'=>'irpp-hideShow irpp-checkbox'
                , 'irpp-hideIfTrue'=>'false'
                , 'irpp-hideShow'=>'irpp-rewrite-box'
            );
            $irpp->Form->checkbox('irpRewriteActive', $irpp->Options->isRewriteActive(), 1, $args);
            $args=array('id'=>'irpp-rewrite-box', 'name'=>'irpp-rewrite-box', 'style'=>'margin-top:10px;');
            $irpp->Form->divStarts($args);
            {
                $irpp->Form->number('irpRewriteBoxesCount', $irpp->Options->getRewriteBoxesCount());
                $irpp->Form->number('irpRewritePostsDays', $irpp->Options->getRewritePostsDays());
                $irpp->Form->number('irpRewriteThreshold', $irpp->Options->getRewriteThreshold(), $args);

                $irpp->Form->number('irpHookPriority', $irpp->Options->getHookPriority());

                $irpp->Form->textarea('irpClassDivExclude', $irpp->Options->getClassDivExclude(), array('rows'=>5));

                $irpp->Form->checkbox('irpRewriteAtEnd', $irpp->Options->isRewriteAtEnd());
                $irpp->Form->checkbox('irpStatisticsEnabled', $irpp->Options->isStatisticsEnabled());
                $irpp->Form->checkbox('irpRewriteStaticLinks', $irpp->Options->isRewriteStaticLinks());
                $irpp->Form->checkbox('irpPlaceInsideSpanElements', $irpp->Options->isPlaceInsideSpanElements());
                $irpp->Form->checkbox('irpDoNotIncludeCssInBox', $irpp->Options->isDoNotIncludeCssInBox());
                $irpp->Form->p('');

                $options=$irpp->Options->getRewritePostTypes();
                $types=$irpp->Utils->query(IRPP_QUERY_POST_TYPES);
                foreach($types as $v) {
                    $v=$v['name'];
                    $irpp->Form->checkbox('irpRewritePostType_'.$v, $options[$v]);
                }
            }
            $irpp->Form->divEnds();

            $irpp->Form->p('EngineSection');
            $irpp->Form->divStarts();
            {
                $options=array(
                    IRPP_ENGINE_SEARCH_CATEGORIES_TAGS
                    , IRPP_ENGINE_SEARCH_CATEGORIES
                    , IRPP_ENGINE_SEARCH_TAGS
                    , IRPP_ENGINE_SEARCH_CATEGORIES_SUBCATEGORIES
                    , IRPP_ENGINE_SEARCH_CATEGORIES_SUBCATEGORIES_TAGS
                );
                $irpp->Form->select('irpEngineSearch', $irpp->Options->getEngineSearch(), $options);

                // Exclude Options
                // exclude categories
                $args = array(
                    'hide_empty' => false,
                );
                $categories = get_categories($args);
                $catList = [];
                foreach ($categories as $category) {
                    $catList[] = $category->name;
                }
                $excluded = $irpp->Options->getExcludedCategories();
                $irpp->Form->checkSelect('irpExcludeCategories', 'irpp-exclude-cats', $excluded, $catList);

                // exclude tags
                $tags = get_tags($args);
                $tagList = [];
                foreach ($tags as $tag) {
                    $tagList[] = $tag->name;
                }
                $excluded = $irpp->Options->getExcludedTags();
                $irpp->Form->checkSelect('irpExcludeTags', 'irpp-exclude-tags', $excluded, $tagList);

                $irpp->Form->br();

                // CSS options
                $options=array();
                $options[]=array('id'=>'nofollow', 'name'=>'nofollow');
                $options[]=array('id'=>'dofollow', 'name'=>'dofollow');
                $k='linkRel';

                $irpp->Form->select($prefix.$k, $irpp->Utils->get($template, $k), $options);
                $options=array();
                $options[]=array('id'=>'_blank', 'name'=>'_blank');
                $options[]=array('id'=>'_self', 'name'=>'_self');
                $k='linkTarget';
                $irpp->Form->select($prefix.$k, $irpp->Utils->get($template, $k), $options);
            }
            $irpp->Form->divEnds();

            $irpp->Form->p('MetaboxSection');
            $irpp->Form->divStarts();
            {
                $metaboxes=$irpp->Options->getMetaboxPostTypes();
                $types=$irpp->Utils->query(IRPP_QUERY_POST_TYPES);
                foreach($types as $template) {
                    $template=$template['name'];
                    $irpp->Form->checkbox('metabox_'.$template, $metaboxes[$template]);
                }
            }
            $irpp->Form->divEnds();
        }
        $irpp->Form->divEnds();
    } else {
        $irpp->Form->hidden('onlyLicense', 1);
    }

    $irpp->Form->nonce('irpp_settings');
    $irpp->Form->submit('Save');
    $irpp->Form->formEnds(false);
    $irpp->Form->helps=FALSE;

	$args=array('id'=>'irpp-sidebar', 'style'=>'float:left; max-width: 250px; margin-left:10px');
	$irpp->Form->divStarts($args);

	$count=$irpp->Tabs->getPluginsCount();
	$plugins=array();
	while(count($plugins)<1) {
		$id=rand(1, $count);
		if(!isset($plugins[$id])) {
			$plugins[$id]=$id;
		}
	}

	$count=$irpp->Tabs->drawContactUsWidget();
	foreach($plugins as $id) {
		$count=$irpp->Tabs->drawPluginWidget($id);
	}

    $irpp->Form->divEnds();
	
}
function irpp_notice_pro_features() {
    global $irpp;

    ?>
    <br/>
    <div class="message updated below-h2" style="max-width:600px;">
        <div style="height:10px;"></div>
        <?php
        $i=1;
        while($irpp->Lang->H('Notice.ProHeader'.$i)) {
            $irpp->Lang->P('Notice.ProHeader'.$i);
            echo '<br/>';
            ++$i;
        }
        $i=1;
        ?>
        <br/>
        <?php

        while($irpp->Lang->H('Notice.ProFeature'.$i)) { ?>
            <div style="clear:both; margin-top: 2px;"></div>
            <div style="float:left; vertical-align:middle; height:24px; margin-right:5px;">
                <img src="<?php echo esc_url(IRPP_PLUGIN_IMAGES)?>tick.png" />
            </div>
            <div style="float:left; vertical-align:middle; height:24px;">
                <?php $irpp->Lang->P('Notice.ProFeature'.$i)?>
            </div>
            <?php ++$i;
        }
        ?>
        <div style="clear:both;"></div>
        <div style="height:10px;"></div>
    </div>
    <br/>
<?php }
