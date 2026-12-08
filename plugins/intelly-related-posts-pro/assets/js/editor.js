var IRPP = {};
var IRPP_ACE_code;

IRPP.replace = function(target, search, replacement) {
    return target.split(search).join(replacement);
}

function IRPP_pretty_print(text) {
    text = IRPP.replace(text, '} .', '}\n.');
    text = IRPP.replace(text, '{ ', '{\n\t');
    text = IRPP.replace(text, '; ', ';\n\t');
    text = IRPP.replace(text, '\t}', '}');
    return text;
}

function IRPP_ace_set_text(text) {
    IRPP_ACE_code.setValue(text);
    IRPP_ACE_code.session.selection.clearSelection();
}

jQuery.noConflict()(function($){
    try {
        var text;
        text = $('#template-customStyleAce').html();
        text = IRPP.replace(text, '&lt;', '<');
        text = IRPP.replace(text, '&gt;', '>');
        text = IRPP.replace(text, '&amp;', '&');
        text = IRPP.replace(text, '\\"', '"');
        text = IRPP_pretty_print(text);

        IRPP_ACE_code = ace.edit("template-customStyleAce");
        IRPP_ACE_code.renderer.setShowGutter(true);
        IRPP_ACE_code.setTheme("ace/theme/monokai");
        IRPP_ACE_code.getSession().setMode("ace/mode/css");
        IRPP_ACE_code.getSession().setUseSoftTabs(true);
        IRPP_ACE_code.getSession().setUseWrapMode(true);
        IRPP_ACE_code.session.setUseWorker(true)
        IRPP_ace_set_text(text);
        
        $('#template-customStyleAce').focusout(function() {
            //console.log('ace editor focus out');
            var $hidden = $('#template-customStyle');
            var code = IRPP_ACE_code.getValue();
            $hidden.val(code);
            IRPP_changeRelatedBox();
        });
        $('#template-customStyleAce').trigger('focusout');
    } catch(e) {
        if (e) {
            return;
        }
    }
});
