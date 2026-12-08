<?php
add_action('admin_head', 'irpp_add_mce_button');
function irpp_add_mce_button() {
    global $typenow;
    global $irpp;

    if (!current_user_can('edit_posts') && !current_user_can('edit_pages')) {
        return;
    }

    $postTypes = $irpp->Utils->getSelectedPostTypes();

    if(!in_array($typenow, $postTypes)) {
        return;
    }
    if (get_user_option('rich_editing') == 'true') {
        add_filter("mce_external_plugins", "irpp_add_mce_plugin");
        add_filter('mce_buttons', 'irpp_register_mce_button');
    }
}

function irpp_add_mce_plugin($plugin_array) {
    $plugin_array['irpp_mce_button']=IRPP_PLUGIN_ASSETS.'js/button-mce.js';
    return $plugin_array;
}
function irpp_register_mce_button($buttons) {
    array_push($buttons, "irpp_mce_button");
    return $buttons;
}

function irpp_ui_button_editor() {
    global $irpp;

    wp_enqueue_style( 'irpp_select2_style', IRPP_PLUGIN_ASSETS . 'css/style.css' );
    wp_enqueue_script( 'irpp_common', IRPP_PLUGIN_ASSETS . 'js/common.js', array('jquery') );
    $postType = '';
    if ( isset($_REQUEST['irpp_post_type']) ) {
        $postType = sanitize_text_field($_REQUEST['irpp_post_type']);
    }
    wp_add_inline_script( 'irpp_common', 'const search_data = ' . json_encode( array(
        'post_type' => $postType ) ) );
        
    $irpp->Utils->printScriptCss();
    $irpp->Form->prefix='Editor';
    $irpp->Form->labels=FALSE;

    $args=array('class'=>'wp-admin wp-core-ui admin-bar'
        , 'style'=>'padding:10px; margin-left:auto; margin-right:auto;');
    $irpp->Form->formStarts('post', '', $args);
    {
        ?>
        <p style="text-align:center;"><?php $irpp->Lang->P('EditorSubtitle') ?></p>
        <?php
        $irpp->Form->select('irpPostId', '', array() );
        ?>
        <div style="clear:both;"></div>
        <p style="text-align:right;">
            <input type="button" id="btnInsert" class="button button-primary irpp-button irpp-submit" value="<?php $irpp->Lang->P('Insert')?>"/>
            <input type="button" id="btnClose" class="button irpp-button" value="<?php $irpp->Lang->P('Cancel')?>"/>
        </p>
    <?php
    }
    $irpp->Form->formEnds();
    exit;
}

