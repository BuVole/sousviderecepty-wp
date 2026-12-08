<?php

class IRPP_AppOptions extends IRPP_Options {
    public function __construct() {
    }

    public function getMarginTop() {
        return $this->getOption('MarginTop', '0em');
    }
    public function setMarginTop($value) {
        $this->setOption('MarginTop', $value);
    }
    public function getMarginBottom() {
        return $this->getOption('MarginBottom', '1em');
    }
    public function setMarginBottom($value) {
        $this->setOption('MarginBottom', $value);
    }

    public function hasRelatedPostsIds() {
        $array=$this->getRequest('RelatedPostsIds', array());
        return (is_array($array) && count($array)>0);
    }
    public function initRelatedPostsIds($ids, $postId = -1)
    {
        $staticLinks = $this->isRewriteStaticLinks();
        if ($postId > 0 && $staticLinks) {
            $ids = $this->getStaticLinks($postId, $ids);
        }
        $this->setRequest('RelatedPostsIds', $ids);
        if ($ids && !$staticLinks) {
            shuffle($ids);
        }
        $this->setRequest('ToShowPostsIds', $ids);
        $this->setRequest('ShownPostsIdsSequence', array());
        $this->setRewriteBoxesWritten(0);
    }

    private function getStaticLinks($postId, $ids)
    {
        $key = 'POST_' . $postId;
        $staticIds = $this->getOption($key, array());
        $checkedDate = get_the_modified_date('', $postId) . ' ' . get_the_modified_time('', $postId);
        if (empty($staticIds)) {
            $data = array (
                'date' => $checkedDate,
                'ids' => $ids
            );
            $this->setOption($key, $data);
        } else {
            $savedDate = $staticIds['date'];
            $savedIds = $staticIds['ids'];
            $valid = $this->validatePostIds($savedIds);
            if (!$valid || $savedDate != $checkedDate) {
                $data = array (
                    'date' => $checkedDate,
                    'ids' => $ids
                );
                $this->setOption($key, $data);
            } else {
                $ids = $savedIds;
            }
        }
        return $ids;
    }

    private function validatePostIds($ids)
    {
        foreach ($ids as $id) {
            $status = get_post_status($id);
            if ($status === false) {
                return false;
            }
        }
        return true;
    }

    public function refreshRelatedPostsIds() {
        $ids=$this->getRequest('RelatedPostsIds', array());
        $this->initRelatedPostsIds($ids);
    }
    //if you pass maxIds as a number this function take next [maxIds] posts to show as related
    //if you pass maxIds as an array of postsIds will return this array as posts to show as related
    public function getToShowPostsIds($maxIds, $repeat=FALSE) {
        $result=array();
        $maxIds=intval($maxIds);
        if(!$this->hasRelatedPostsIds()) {
            return $result;
        }

        $toShow=$this->getRequest('ToShowPostsIds', array());
        if(is_numeric($maxIds)) {
            if(!is_array($toShow) || (count($toShow)==0 && !$repeat)) {
                return $result;
            }
            while($maxIds>0) {
                if(count($toShow)==0) {
                    if($repeat) {
                        //i can use again the posts shown
                        $toShow=$this->getRequest('RelatedPostsIds');
                        shuffle($toShow);
                    } else {
                        break;
                    }
                }

                $postId=array_pop($toShow);
                $result[]=$postId;
                --$maxIds;
            }
        } elseif(is_array($maxIds)) {
            $toShow=array_diff($toShow, $maxIds);
            $result=$maxIds;
        }
        $this->setRequest('ToShowPostsIds', $toShow);

        //update the sequence shown
        $array=$this->getRequest('ShownPostsIdsSequence', array());
        $array[]=$result;
        $this->setRequest('ShownPostsIdsSequence', $array);

        return $result;
    }
    public function getShownPostsIdsSequence() {
        return $this->getRequest('ShownPostsIdsSequence', array());
    }

    public function getPostShown() {
        return $this->getRequest('PostShown', NULL);
    }
    public function setPostShown($value) {
        $this->setRequest('PostShown', $value);
    }
    public function isPostShownExcluded() {
        global $irpp;
        $array=$this->getExcludedPostsIds();
        $post=$this->getPostShown();

        $result=FALSE;
        if(!$post || !isset($post->ID)) {
            $result=TRUE;
        } elseif(in_array($post->ID, $array)) {
            $irpp->Log->info('POST ID=%s IN RELATED POSTS EXCLUDE LIST', $post->ID);
            $result=TRUE;
        } else {
            $result=FALSE;
        }
        return $result;
    }
    public function isShortcodeUsed() {
        return $this->getRequest('ShortcodeUsed', 0);
    }
    public function setShortcodeUsed($value) {
        $this->setRequest('ShortcodeUsed', $value);
    }

    public function getThemeDefaultColors($theme, $colors) {
        global $irpp;
        $n  = $theme;
        $dt = $irpp->HtmlTemplate->getDefaults();
        $colors['ctaTextColor']   = $this->getColor( $dt[$n]['ctaTextColor'] );
        $colors['postTitleColor'] = $this->getColor( $dt[$n]['postTitleColor'] );
        $colors['boxColor']       = $this->getColor( $dt[$n]['boxColor'] );
        $colors['borderColor']    = $this->getColor( $dt[$n]['borderColor'] );
        return $colors;
    }

    public function getTemplateStyle() {
        global $irpp;

        $defaults=array(
            'template'=>''
            , 'linkRel'=>$this->getOption('LinkRel', IRP_DEFAULT_LINK_REL_ATTRIBUTE)
            , 'linkTarget'=>$this->getOption('LinkTarget', '_blank')
            , 'design'=>$this->getOption('Design', 1)
            , 'ctaText'=>$this->getOption('RelatedText', 'READ')
            , 'ctaTextColor'=>$this->getOption('TemplateRelatedTextColor', '')
            , 'postTitleColor'=>$this->getOption('TemplateRelatedTextColor', '')
            , 'boxColor'=>$this->getOption('TemplateBackgroundColor', '')
            , 'borderColor'=>$this->getOption('TemplateBorderColor', '')
            , 'hasShadow'=>$this->getOption('TemplateShadow', FALSE)
            , 'hasPoweredBy'=>$this->getOption('ShowPoweredBy', TRUE)
            , 'boxOpacity'=>100
        );
        $result=$this->getOption('TemplateStyle', $defaults);
        $names = $irpp->HtmlTemplate->getTemplatesNames();
        if ( $result['template'] == '' || !in_array($result['template'], $names) ) {
            if ( count($names) > 0 ) {
                $n                  = $names[0];
                $result['template'] = $n;
                $result = $this->getThemeDefaultColors($n, $result);
            }
        }
        return $result;
    }
    public function setTemplateStyle($value) {
        $this->setOption('TemplateStyle', $value);
    }

    //is related posts active in posts without any [irl] shortcodes defined
    public function isRewriteActive() {
        return $this->getOption('RewriteActive', 1);
    }
    public function setRewriteActive($value) {
        $this->setOption('RewriteActive', $value);
    }

    public function isPlaceInsideSpanElements() {
        return $this->getOption('PlaceInsideSpanElements', 1);
    }

    public function setPlaceInsideSpanElements($value) {
        $this->setOption('PlaceInsideSpanElements', $value);
    }

    public function isDoNotIncludeCssInBox() {
        // 0 = include css with the link box, 1 = put css at end of body
        return $this->getOption('DoNotIncludeCssInBox', 0);
    }

    public function setDoNotIncludeCssInBox($value) {
        $this->setOption('DoNotIncludeCssInBox', $value);
    }

    public function isRewriteStaticLinks()
    {
        return $this->getOption('RewriteStaticLinks', false);
    }

    public function setRewriteStaticLinks($value)
    {
        if (!$value && $this->isRewriteStaticLinks()) {
            // remove all saved links
            global $wpdb;
            $wpdb->query($wpdb->prepare("DELETE FROM `wp_options` where option_name like 'IRP_POST_%'"));
        }
        $this->setOption('RewriteStaticLinks', $value);
    }

    public function isStatisticsEnabled()
    {
        return $this->getOption('StatisticsEnabled', 0);
    }

    public function setStatisticsEnabled($value)
    {
        $this->setOption('StatisticsEnabled', $value);
    }

    public function getExcludedPostsIds() {
        return $this->getOption('ExcludedPostsIds', array());
    }
    public function setExcludedPostsIds($value) {
        $value=array_unique($value);
        $this->setOption('ExcludedPostsIds', $value);
    }
    public function getMetaboxPostTypes($create=TRUE) {
        global $irpp;
        $result=$this->getOption('MetaboxPostTypes', array());
        if($create) {
            $types=$irpp->Utils->query(IRPP_QUERY_POST_TYPES);
            foreach($types as $v) {
                $v=$v['id'];
                if(!isset($result[$v]))  {
                    $result[$v]=($v=='post' ? 1 : 0);
                }
            }
        }
        // We used to try to apply the automatic IRP to pages even though it never really worked.
        // The unset is here to expunge the value from the database. The unset needs to stay
        // here because a $create will put it back into the database and if it's returned from
        // here, the IRP checkbox will be placed in the page editor.
        unset($result['page']);
        return $result;
    }
    public function setMetaboxPostTypes($values) {
        $this->setOption('MetaboxPostTypes', $values);
    }
    //is integrated with which post types?
    public function getRewritePostTypes($create=TRUE) {
        global $irpp;
        $result=$this->getOption('RewritePostTypes', array());
        if($create) {
            $types=$irpp->Utils->query(IRPP_QUERY_POST_TYPES);
            foreach($types as $v) {
                $v=$v['id'];
                if(!isset($result[$v]))  {
                    $result[$v]=($v=='post' ? 1 : 0);
                }
            }
        }
        return $result;
    }
    public function setRewritePostTypes($values) {
        $this->setOption('RewritePostTypes', $values);
    }
    //how many related posts boxes we have to include?
    public function getRewriteBoxesCount() {
        return intval($this->getOption('RewriteBoxesCount', 3));
    }
    public function setRewriteBoxesCount($value) {
        $this->setOption('RewriteBoxesCount', $value);
    }
    //how many related posts we see in each box?
    public function getRewritePostsInBoxCount() {
        //return $this->getOption('RewritePostsInBoxCount', 1);
        return 1;
    }
    public function setRewritePostsInBoxCount($value) {
        $this->setOption('RewritePostsInBoxCount', $value);
    }
    public function getRewritePostsDays() {
        return intval($this->getOption('RewritePostsDays', 0));
    }
    public function setRewritePostsDays($value) {
        $this->setOption('RewritePostsDays', intval($value));
    }
    //how many words we have to "wait" before inserting a related box
    public function getRewriteThreshold() {
        return intval($this->getOption('RewriteThreshold', 250));
    }
    public function setRewriteThreshold($value) {
        $this->setOption('RewriteThreshold', $value);
    }
    //hook priority
    public function getHookPriority() {
        return intval($this->getOption('HookPriority', 99999));
    }
    public function setHookPriority($value) {
        $this->setOption('HookPriority', $value);
    }
    // list of div classes to exclude
    public function getClassDivExclude() {
        return $this->getOption('ClassDivExclude', IRPP_DEFAULT_DIV_CLASSES_EXCLUDE);
    }
    public function setClassDivExclude($value) {
        $names = explode(',', $value);
        sort($names);
        $names = array_unique($names);
        $names = array_filter($names, function($value) { return !is_null($value) && $value !== ''; });
        $newValue = '';
        if (!empty($names)) {
            $newValue = implode(',', $names);
        }
        $this->setOption('ClassDivExclude', $newValue);
    }

    //include also a related box in the end?
    public function isRewriteAtEnd() {
        return $this->getOption('RewriteAtEnd', TRUE);
    }
    public function setRewriteAtEnd($value) {
        $this->setOption('RewriteAtEnd', $value);
    }

    //how many boxes are already been written?
    public function getRewriteBoxesWritten() {
        return $this->getRequest('RewriteBoxesWritten', 0);
    }
    public function setRewriteBoxesWritten($value) {
        $this->setRequest('RewriteBoxesWritten', $value);
    }

    // Excluded Categories
    public function getExcludedCategories()
    {
        return $this->getOption('ExcludedCategories', []);
    }
    public function getExcludedCategoriesAsId()
    {
        $categories = $this->getOption('ExcludedCategories', []);
        $result = [];
        foreach ($categories as $category) {
            $result[] = get_cat_ID($category);
        }
        return $result;
    }
    public function setExcludedCategories($list)
    {
        if (is_array($list)) {
            $this->setOption('ExcludedCategories', $list);
        }
    }

    // Excluded Tags
    public function getExcludedTags()
    {
        return $this->getOption('ExcludedTags', []);
    }
    public function getExcludedTagsAsId()
    {
        $tags = $this->getOption('ExcludedTags', []);
        $result = [];
        $args = array(
            'hide_empty' => false,
        );
        $availableTags = get_tags($args);
        $tagList = [];
        foreach ($availableTags as $t) {
            $tagList[$t->name] = $t->term_id;
        }
        foreach ($tags as $tag) {
            $result[] = $tagList[$tag];
        }
        return $result;
    }
    public function setExcludedTags($list)
    {
        if (is_array($list)) {
            $this->setOption('ExcludedTags', $list);
        }
    }

    public function getEngineSearch() {
        return $this->getOption('EngineSearch', IRPP_ENGINE_SEARCH_CATEGORIES_TAGS);
    }
    public function setEngineSearch($value) {
        $this->setOption('EngineSearch', $value);
    }

    public function getMaxExecutionTime(){
        return $this->getOption('MaxExecutionTime', -1);
    }
    public function resetMaxExecutionTime(){
        $this->setOption('MaxExecutionTime', -1);
    }
    public function updateMaxExecutionTime($value){
        $now=$this->getMaxExecutionTime();
        if($value>$now) {
            $this->setOption('MaxExecutionTime', $value);
        }
    }

    // link statistics
    public function getLinkStatistics()
    {
        return $this->getOption('LinkStatistics', []);
    }

    public function setLinkStatistics($value)
    {
        if (is_array($value)) {
            $this->setOption('LinkStatistics', $value);
        }
    }

    public function pushCssStyle($code) {
        global $irpp;
        if(is_array($code)) {
            $code=implode("\n", $code);
        }
        $code=str_replace('<style>', '', $code);
        $code=str_replace('</style>', '', $code);
        $code=$irpp->Utils->trimCode($code);

        $array=$this->getCssStyles();
        $exists=FALSE;
        if(count($array)>0) {
            foreach($array as $v) {
                if(trim($v)==trim($code)) {
                    $exists=TRUE;
                    break;
                }
            }
        }
        if(!$exists) {
            $array[]=$code;
            $this->setRequest('CssStyles', $array);
        }
    }
    public function getCssStyles() {
        return $this->getRequest('CssStyles', array());
    }

    public function getColor($color) {
        global $irpp;
        $result=$color;
        if(!$irpp->Utils->startsWith($color, '#')) {
            $colors=$this->getLegacyColors();
            $v=$irpp->Utils->geti($colors, $color, FALSE);
            if($v!==FALSE) {
                $result=$v['color'];
            } else {
                $colors=$this->getColors();
                $v=$irpp->Utils->geti($colors, $color, FALSE);
                if($v!==FALSE) {
                    $result=$v['color'];
                }
            }
        }
        return $result;
    }
    public function getHoverColor($color) {
        $color=$this->getColor($color);
        $colors=$this->getLightDarkColors();
        $result='';
        foreach($colors as $k=>$v) {
            if ( strcasecmp($v['light'], $color) === 0 ) {
                $result=$v['dark'];
                break;
            } elseif( strcasecmp($v['dark'], $color) === 0 ) {
                $result=$v['light'];
                break;
            }
        }
        return $result;
    }
    private function getHexColor($color, $n=0) {
        $keywords = preg_split("/[\s,;\/]+/", $color, -1, PREG_SPLIT_NO_EMPTY);
        if ( count($keywords) > $n ) {
            $v = sanitize_hex_color( $keywords[$n] );
            if (empty($v)) {
                $v = '';
            }
            return $v;
        }
        return '';
    }
    public function getCustomColor($color) {
        return $this->getHexColor($color,0);
    }
    public function getCustomHoverColor($color) {
        return $this->getHexColor($color,1);
    }
    public function getColors($blank='') {
        $array=$this->getLightDarkColors();
        $result=array();
        if($blank!='') {
            $result[$blank]=array('color'=>'', 'fontColor'=>'#464646');
        }
        foreach($array as $k=>$v) {
            if(isset($v['color'])) {
                $a=array();
                $a['color']=$v['color'];
                if(isset($v['fontColor'])) {
                    $a['fontColor']=$v['fontColor'];
                }
                $result[$k]=$a;
            }
            if(isset($v['light'])) {
                $a=array();
                $a['color']=$v['light'];
                if(isset($v['fontLight'])) {
                    $a['fontColor']=$v['fontLight'];
                }
                $result[$k.' Light']=$a;
            }
            if(isset($v['dark'])) {
                $a=array();
                $a['color']=$v['dark'];
                if(isset($v['fontDark'])) {
                    $a['fontColor']=$v['fontDark'];
                }
                $result[$k.' Dark']=$a;
            }
        }

        ksort($result);
        return $result;
    }
    //$colors['(Default)']=array('color'=>'', 'fontColor'=>'#464646');
    public function getLightDarkColors() {
        $colors['WHITE']=array(
            'light'=>'#FFFFFF', 'fontLight'=>'#464646'
            , 'dark'=>'#eaeaea', 'fontDark'=>'#464646'
        );
        $colors['AQUA']=array('light'=>'#1ABC9C', 'dark'=>'#16A085');
        $colors['GREEN']=array('light'=>'#2ECC71', 'dark'=>'#27AE60');
        $colors['VIOLET']=array('light'=>'#9B59B6', 'dark'=>'#8E44AD');
        $colors['BLUE #1']=array('light'=>'#3498DB', 'dark'=>'#2980B9');
        $colors['BLUE #2']=array('light'=>'#34495E', 'dark'=>'#2C3E50');
        $colors['YELLOW']=array('light'=>'#F1C40F', 'dark'=>'#F39C12');
        $colors['ORANGE']=array('light'=>'#E67E22', 'dark'=>'#D35400');
        $colors['RED']=array('light'=>'#E74C3C', 'dark'=>'#C0392B');
        $colors['GREY #1']=array(
            'light'=>'#ECF0F1', 'fontLight'=>'#464646'
            , 'dark'=>'#e6e6e6', 'fontDark'=>'#464646'
        );
        $colors['GREY #2']=array('light'=>'#95A5A6', 'dark'=>'#7F8C8D');
        $colors['BLACK']=array('light'=>'#141414', 'dark'=>'#000000');
        ksort($colors);
        return $colors;
    }
    public function getLegacyColors() {
        $colors=array();
        $colors['(Default)']=array('color'=>'', 'fontColor'=>'#464646');
        $colors['WHITE']=array('color'=>'#FFFFFF', 'fontColor'=>'#464646');
        $colors['LIGHT GREY']=array('color'=>'#ECF0F1', 'fontColor'=>'#464646');
        $colors['DARK GREY']=array('color'=>'#555555');
        $colors['BLACK']=array('color'=>'#000000');

        $colors['(Transparent)']=array('color'=>'', 'fontColor'=>'#464646');
        $colors['WHITE']=array('color'=>'#FFFFFF', 'fontColor'=>'#464646');
        $colors['LIGHT GREY']=array('color'=>'#ECF0F1', 'fontColor'=>'#464646');
        $colors['DARK GREY']=array('color'=>'#555555');
        $colors['BLACK']=array('color'=>'#000000'); //black

        $colors['(Transparent)']=array('color'=>'', 'fontColor'=>'#464646');
        $colors['TURQUOISE']=array('color'=>'#1ABC9C'); //Aqua
        $colors['EMERALD']=array('color'=>'#2ECC71'); //green
        $colors['AMETHYST']=array('color'=>'#9B59B6');//violet
        $colors['PETER RIVER']=array('color'=>'#3498DB');//blue
        $colors['WET ASPHALT']=array('color'=>'#34495E');//blue
        $colors['SUN FLOWER']=array('color'=>'#F1C40F');//yellow
        $colors['CARROT']=array('color'=>'#E67E22');//orange
        $colors['ALIZARIN']=array('color'=>'#E74C3C');//red
        $colors['CLOUDS']=array('color'=>'#ECF0F1', 'fontColor'=>'#464646');//grey
        $colors['CONCRETE']=array('color'=>'#95A5A6');//grey (+grey)

        $colors['(Transparent)']=array('color'=>'', 'fontColor'=>'#464646');
        $colors['GREEN SEA']=array('color'=>'#16A085');
        $colors['NEPHRITIS']=array('color'=>'#27AE60');
        $colors['WISTERIA']=array('color'=>'#8E44AD');
        $colors['BELIZE HOLE']=array('color'=>'#2980B9');
        $colors['MIDNIGHT BLUE']=array('color'=>'#2C3E50');
        $colors['ORANGE']=array('color'=>'#F39C12');
        $colors['PUMPKIN']=array('color'=>'#D35400');
        $colors['POMEGRANATE']=array('color'=>'#C0392B');
        $colors['SILVER']=array('color'=>'#BDC3C7');
        $colors['ASBESTOS']=array('color'=>'#7F8C8D');
        ksort($colors);
        return $colors;
    }

    public function getTemplateUUID($template) {
        $uuid=$this->getRequest("Template>".$template);
        if(!$uuid) {
            $uuid="s".md5($template."-".gmdate("Ymd"));
            $this->setRequest("Template>".$template, $uuid);
        }
        return $uuid;
    }
}