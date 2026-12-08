<?php
function irpp_ui_whats_new() {
    ?>
    <p class="irpp-headline">Welcome to Inline Related Posts (v.<?php echo esc_html(IRPP_PLUGIN_VERSION) ?>)</p>
    <p class="irpp-headline" style="font-size: 35px;">Get even more page views with box themes</p>
    <div style="clear:both; height:30px;"></div>

    <div style="text-align:center; width:auto;">
        <img src="<?php echo esc_url(IRPP_PLUGIN_ASSETS) ?>landing/mac-irl-wahtsnew.png" />
    </div>
    <div style="clear:both; height:30px;"></div>

    <table class="irpp-grid">
        <tr>
            <td><img src="<?php echo esc_url(IRPP_PLUGIN_ASSETS) ?>landing/img-whatsnew.001.jpg" /></td>
            <td><img src="<?php echo esc_url(IRPP_PLUGIN_ASSETS) ?>landing/img-whatsnew.002.jpg" /></td>
            <td><img src="<?php echo esc_url(IRPP_PLUGIN_ASSETS) ?>landing/img-whatsnew.003.jpg" /></td>
        </tr>
        <tr>
            <td>Box Themes</td>
            <td>More colors</td>
            <td>Featured Image</td>
        </tr>
    </table>
    <div style="clear:both"></div>

    <hr/>

    <p class="irpp-headline">Get gorgeous themes with Inline Related Posts PRO</p>
    <table class="irpp-grid">
        <tr>
            <td style="text-align:left;">
                <?php irpp_notice_pro_features() ?>
            </td>
            <td>
                <div style="border:1px dashed red; padding:10px;">
                    <iframe width="560" height="350" src="https://www.youtube.com/embed/CjdTr14Nd1g" frameborder="0" allowfullscreen></iframe>
                </div>
            </td>
        </tr>
    </table>

    <table class="irpp-grid">
        <tr>
            <td>
                <form method="get" action="<?php echo esc_url(IRPP_PAGE_SETTINGS) ?>">
                    <input type="hidden" name="page" value="<?php echo esc_attr(IRPP_PLUGIN_SLUG)?>" />
                    <input type="submit" class="button-primary" value="CONTINUE USING PREMIUM VERSION ››" />
                </form>
            </td>
        </tr>
    </table>
<?php }