<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class IRPP_Form {
    var $prefix='Form';
    var $labels=TRUE;
    var $leftLabels=TRUE;
    var $newline;
    var $helps=FALSE;

    var $tags=FALSE;
    var $tagNew=FALSE;
    var $leftTags=FALSE;

    public function __construct() {
    }

    //args can be a string or an associative array if you want
    private function getTextArgs($args, $defaults, $excludes=array()) {
        $result=$args;
        if(is_string($excludes)) {
            $excludes=explode(',', $excludes);
        }
        if(is_array($result) && count($result)>0) {
            $result='';
            foreach($args as $k=>$v) {
                if(count($excludes)==0 || !in_array($k, $excludes)) {
                    $result.=' '.$k.'="'.$v.'"';
                }
            }
        } elseif(!$args) {
            $result='';
        }
        if(is_array($defaults) && count($defaults)>0) {
            foreach($defaults as $k=>$v) {
                if(count($excludes)==0 || !in_array($k, $excludes)) {
                    if(stripos($result, $k.'=')===FALSE) {
                        $result.=' '.$k.'="'.$v.'"';
                    }
                }
            }
        }
        return $result;
    }

    public function help($name) {
        global $irpp;
        if(!$this->helps) return;

        $k=$this->prefix.'.'.$name.'.Tooltip';
        $label=$irpp->Lang->L($k);
        ?>
        <img src="<?php echo esc_url(IRPP_PLUGIN_IMAGES).'question-mark.png'?>" class="irpp-help" id="<?php echo esc_attr($name)?>-help" alt="<?php echo esc_attr($label)?>" />
    <?php
    }
    public function label($name, $args='') {
        global $irpp;
        $defaults=array('class'=>'');
        $otherText=$this->getTextArgs($args, $defaults, array('label', 'id'));

        $k=$this->prefix.'.'.$name;
        if(!is_array($args)) {
            $args=array();
        }
        if(isset($args['label']) && $args['label']) {
            $k=$args['label'];
        }
        $label=$irpp->Lang->L($k);
        $for=(isset($args['id']) ? $args['id'] : $name);

        //check if is a mandatory field by checking the .txt language file
        $k=$this->prefix.'.'.$name.'.check';
        if($irpp->Lang->H($k)) {
            $label.=' (*)';
        }

        $aClass='';
        ?>
        <label for="<?php echo esc_attr($for)?>" <?php echo wp_kses_post($otherText)?> >
            <?php if($this->leftTags) {
                $this->tag();
            }?>
            <span style="float:left; margin-right:5px;" class="<?php echo esc_attr($aClass)?>" id="<?PHP echo esc_attr($for)?>Label"><?php echo wp_kses_post($label)?></span>
            <?php if(!$this->leftTags) {
                $this->tag();
            }?>
        </label>
    <?php }

    public function leftInput($name, $args='') {
        if(!$this->labels) return;

        if($this->leftLabels) {
            $this->help($name);
            $this->label($name, $args);
        }

        if($this->newline) {
            $this->newline();
        }
    }

    public function newline() {
        ?><div class="irpp-form-newline"></div><?php
    }

    public function rightInput($name, $args='') {
        if(!$this->labels) return;
        if (!$this->leftLabels) {
            $this->label($name, $args);
        }
        if ( isset($args['newline']) && !$args['newline'] ) {
            return;
        }
        $this->newline();
    }

    public function formStarts($method='post', $action='', $args=NULL) {
        //$defaults=array('style'=>'margin:1em 0; padding:1px 1em; background:#fff; border:1px solid #ccc;'
        $defaults=array('class'=>'irpp-form');
        $other=$this->getTextArgs($args, $defaults);
        ?>
        <form method="<?php echo esc_attr($method)?>" action="<?php echo esc_url($action)?>" <?php echo wp_kses_post($other)?> >
    <?php }

    public function formEnds($clearfix = true) { ?>
        </form>
        <?php if ($clearfix == true) : ?>
        <div style="clear:both;"></div>
    <?php 
        endif;
    }

    public function divStarts($args=array()) {
        $defaults=array();
        $other=$this->getTextArgs($args, $defaults);
        ?>
        <div <?php echo wp_kses_post($other)?>>
    <?php }
    public function divEnds() { ?>
        </div>
        <div style="clear:both;"></div>
    <?php }

    public function p($message, $v1=NULL, $v2=NULL, $v3=NULL, $v4=NULL, $v5=NULL) {
        global $irpp;
        ?>
        <p style="font-weight:bold;">
            <?php
            $irpp->Lang->P($message, $v1, $v2, $v3, $v4, $v5);
            if($irpp->Lang->H($message.'Subtitle')) { ?>
                <br/>
                <span style="font-weight:normal;">
                    <i><?php $irpp->Lang->P($message.'Subtitle', $v1, $v2, $v3, $v4, $v5)?></i>
                </span>
            <?php } ?>
        </p>
    <?php }

    public function editor($name, $value='', $options=NULL) {
        global $irpp;

        $defaults=array(
            'ui-visible'=>''
            , 'height'=>450
            , 'width'=>700
        );
        $options=$irpp->Utils->parseArgs($options, $defaults);
        $value=$irpp->Utils->get($value, $name , $value);

        $args=array('class'=>'tcmp-label', 'style'=>'width:auto;');
        $this->newline=TRUE;
        $this->leftInput($name, $args);

        $id=$name;

        $text=$value;
        $text=str_replace('<', '&lt;', $text);
        $text=str_replace('>', '&gt;', $text);
        ?>
        <div id="<?php echo esc_attr( $id )?>Ace" style="height:<?php echo esc_attr( $options['height'] ) ?>px; width: <?php echo esc_attr( $options['width'] )?>px;"><?php echo esc_html( $text ) ?></div>
        <textarea id="<?php echo esc_attr( $id )?>" name="<?php echo esc_attr( $id )?>" ui-visible="<?php echo esc_attr( $options['ui-visible'] )?>" style="display: none;"></textarea>

        <?php
        $this->newline=FALSE;
        $this->rightInput($name, $args);
    }

    public function textarea($name, $value='', $args=NULL) {
        if(is_array($value) && isset($value[$name])) {
            $value=$value[$name];
        }
        $defaults=array('rows'=>10, 'class'=>'irpp-textarea');
        $other=$this->getTextArgs($args, $defaults);

        $args=array('class'=>'irpp-label', 'style'=>'width:auto;max-width:750px;');
        $this->newline=TRUE;
        $this->leftInput($name, $args);
        ?>
            <textarea dir="ltr" dirname="ltr" id="<?php echo esc_attr($name) ?>" name="<?php echo esc_attr($name)?>" <?php echo wp_kses_post($other)?> ><?php echo esc_html($value) ?></textarea>
        <?php
        $this->newline=FALSE;
        $this->rightInput($name, $args);
    }

    public function number($name, $value='', $options=NULL) {
        if(!$options) {
            $options=array();
        }
        $options['type']='number';
        $options['autocomplete']='off';
        $options['style']='width:100px;';
        if(!isset($options['min'])) {
            $options['min']=0;
        }
        //if(!isset($options['step'])) {
        //    $options['step']=1;
        //}
        return $this->text($name, $value, $options);
    }
    public function text($name, $value='', $options=NULL) {
        if(is_array($value) && isset($value[$name])) {
            $value=$value[$name];
        }
        $type='text';
        if(isset($options['type'])) {
            $type=$options['type'];
        }
        $defaults=array('class'=>'irpp-'.$type);
        $other=$this->getTextArgs($options, $defaults, 'type');

        $args=array('class'=>'irpp-label');
        $this->leftInput($name, $args);
        ?>
            <input type="<?php echo esc_attr($type)?>" id="<?php echo esc_attr($name) ?>" name="<?php echo esc_attr($name) ?>" value="<?php echo esc_attr($value) ?>" <?php echo wp_kses_post($other)?> />
        <?php
        $this->rightInput($name, $args);
    }

    public function hidden($name, $value='', $args=NULL) {
        if(is_array($value) && isset($value[$name])) {
            $value=$value[$name];
        }
        $defaults=array();
        $other=$this->getTextArgs($args, $defaults);
        ?>
        <input type="hidden" id="<?php echo esc_attr($name) ?>" name="<?php echo esc_attr($name) ?>" value="<?php echo esc_attr($value) ?>" <?php echo wp_kses_post($other)?> />
    <?php }

    public function nonce($action=-1, $name='_wpnonce', $referer=true, $echo=true) {
        wp_nonce_field($action, $name, $referer, $echo);
    }

    public function colorSelect($name, $value, $options, $multiple=FALSE, $args=NULL) {
        $array=array();
        foreach($options as $k=>$v) {
            $color=(isset($v['color']) ? $v['color'] : '');
            $fontColor=(isset($v['fontColor']) ? $v['fontColor'] : 'white');
            $style='';
            if($color!='') {
                if($style!='') {
                    $style.='; ';
                }
                $style.='background-color:'.$color;
            }
            if($fontColor!='') {
                if($style!='') {
                    $style.='; ';
                }
                $style.='color:'.$fontColor.'; font-weight:bold';
            }
            $v['id']=$color;
            $v['name']=$k;
            $v['style']=$style;
            if ( empty( $v['id'] ) ) {
                $v['id'] = $fontColor;
            }
            $array[]=$v;
        }
        if($args) {
            $args=array();
        }
        $args['class']='irppColorSelect';
        return $this->select($name, $value, $array, $multiple, $args);
    }
    public function select($name, $value, $options, $multiple=FALSE, $args=NULL) {
        global $irpp;
        if(is_array($value) && isset($value[$name])) {
            $value=$value[$name];
        }
        $defaults=array('class'=>'irpp-select');
        $other=$this->getTextArgs($args, $defaults);

        if(!is_array($value)) {
            $value=array($value);
        }
        if(is_string($options)) {
            $options=explode(',', $options);
        }
        if(is_array($options) && count($options)>0) {
            if(is_string($options[0]) || !isset($options[0]['id'])) {
                //this is a normal array so I use the values for "id" field and the "name" into the txt file
                $temp=array();
                foreach($options as $v) {
                    $item=array();
                    $item['id']=$v;
                    $item['name']=$v;
                    if($irpp->Lang->H($this->prefix.'.'.$name.'.'.$v)) {
                        $item['name']=$irpp->Lang->L($this->prefix.'.'.$name.'.'.$v);
                    }
                    $temp[]=$item;
                }
                $options=$temp;
            }
        }

        $args=array('class'=>'irpp-label');
        $this->leftInput($name, $args);
        ?>
            <select id="<?php echo esc_attr($name) ?>" name="<?php echo esc_attr($name)?><?php echo ($multiple ? '[]' : '')?>" <?php echo ($multiple ? 'multiple' : '')?> <?php echo wp_kses_post($other)?> >
                <?php
                foreach($options as $v) {
                    $style='';
                    if(isset($v['style'])) {
                        $style=$v['style'];
                    }

                    $selected='';
                    if (in_array($v['id'], $value) || in_array($v['name'], $value)) {
                        $selected=' selected="selected"';
                    }
                    ?>
                    <option value="<?php echo esc_attr($v['id'])?>" <?php echo wp_kses_post($selected)?> style="<?php echo wp_kses_post($style)?>"><?php echo esc_html($v['name'])?></option>
                <?php } ?>
            </select>
        <?php
        $this->rightInput($name, $args);
    }

    public function submit($value='', $args=NULL) {
        global $irpp;
        $defaults=array();
        $other=$this->getTextArgs($args, $defaults);
        if($value=='') {
            $value='Send';
        }
        $this->newline();
        ?>
            <input type="submit" class="button-primary irpp-button irpp-submit" value="<?php $irpp->Lang->P($value)?>" <?php echo wp_kses_post($other)?>/>
    <?php }

    public function delete($id, $action='delete', $args=NULL) {
        global $irpp;
        $defaults=array();
        $other=$this->getTextArgs($args, $defaults);
        ?>
            <input type="button" class="button irpp-button" value="<?php $irpp->Lang->P('Delete?')?>" onclick="if (confirm('<?php $irpp->Lang->P('Are you sure you want to delete?')?>') ) window.location='<?php echo esc_url(IRPP_TAB_BUILDER_URI)?>&action=<?php echo esc_attr($action)?>&id=<?php echo esc_attr($id) ?>&amp;irpp_nonce=<?php echo esc_attr(wp_create_nonce('irpp_delete')); ?>';" <?php echo wp_kses_post($other)?> />
            &nbsp;
        <?php
    }

    public function radio($name, $current=1, $value=1, $args=NULL) {
        if(!is_array($args)) {
            $args=array();
        }
        $args['radio']=TRUE;
        if (!isset($args['id'])) {
            $args['id'] = $name . '_' . $value;
        }
        return $this->checkbox($name, $current, $value, $args);
    }
    public function checkbox($name, $current=1, $value=1, $args=NULL) {
        global $irpp;
        if(is_array($current) && isset($current[$name])) {
            $current=$current[$name];
        }

        if(!is_array($args)) {
            $args=array();
        }

        $label=$name;
        $type='checkbox';
        if(isset($args['radio']) && $args['radio']) {
            $type='radio';
            $label.='_'.$value;
        }

        $defaults=array(
            'class'=>'irpp-checkbox'
            , 'style'=>'margin:0px; margin-right:4px;'
            , 'id'=>$name
        );
        $other=$this->getTextArgs($args, $defaults, 'radio,label,type');
        $prev=$this->leftLabels;
        $this->leftLabels=FALSE;

        $label=(isset($args['label']) ? $args['label'] : $this->prefix.'.'.$label);
        $id=(isset($args['id']) ? $args['id'] : $name);
        $args=array(
            'class'=>''
            , 'style'=>'margin-top:-1px;'
            , 'label'=>$label
            , 'id'=>$id
        );
        $this->leftInput($name, $args);
        ?>
        <input type="<?php echo esc_attr($type) ?>" name="<?php echo esc_attr($name)?>" value="<?php echo esc_attr($value)?>" <?php echo($current==$value ? 'checked="checked"' : '') ?> <?php echo wp_kses_post($other)?> >
        <?php
        if ( $type == 'radio' ) {
            $args['newline'] = false;
        }
        $this->rightInput($name, $args);
        $this->leftLabels=$prev;
    }

    public function checkText($nameActive, $nameText, $value) {
        global $irpp;

        $args=array('class'=>'irpp-hideShow irpp-checkbox'
        , 'irpp-hideIfTrue'=>'false'
        , 'irpp-hideShow'=>$nameText.'Text');
        $this->checkbox($nameActive, $value, 1, $args);
        ?>
        <div id="<?php echo esc_attr($nameText)?>Text" style="float:left;">
            <?php
            $prev=$this->labels;
            $this->labels=FALSE;
            $args=array();
            $this->text($nameText, $value, $args);
            $this->labels=$prev;
            ?>
        </div>
    <?php }

    //create a checkbox with a left select visible only when the checkbox is selected
    public function checkSelect($nameActive, $nameArray, $value, $values) {
        global $irpp;
        ?>
        <div id="<?php echo esc_attr($nameArray)?>Box" style="float:left;">
            <?php
            $args=array('class'=>'irpp-hideShow irpp-checkbox'
                , 'irpp-hideIfTrue'=>'false'
                , 'irpp-hideShow'=>$nameArray.'Tags');
            $state = 0;
            if (!empty($value) && is_array($value)) {
                $state = 1;
            }
            $this->checkbox($nameActive, $state, 1, $args);
            if(TRUE) { ?>
                <div id="<?php echo esc_attr($nameArray)?>Tags" style="float:left;">
                    <?php
                    $prev=$this->labels;
                    $this->labels=FALSE;
                    $args = array('class' => 'irpp-select irppLineTags');
                    $this->select($nameArray, $value, $values, TRUE, $args);
                    $this->labels=$prev;
                    ?>
                </div>
            <?php } ?>
        </div>
    <?php
        $this->newline();
    }

    public function br() { ?>
        <br/>
    <?php }
    public function tag($overridePremium=FALSE) {
        global $irpp;

        if(!$this->tags || !$this->tagNew) {
            return;
        }

        $tagClass='irpp-tag-free';
        $tagText='NEW!';
        ?>
        <div style="float:left;" class="irpp-tag <?php echo esc_attr($tagClass)?>"><?php echo wp_kses_post($tagText)?></div>
    <?php
    }
    
    public function LicenseKeyPopup() {
        global $irpp;
        if ( $irpp->Options->getExpiredLicense() == true ) {
            $irpp->Options->pushWarningMessage('Your license code has expired, you will not receive updates or support for this plugin.');
            $irpp->Options->writeMessages();
        }
    }
}