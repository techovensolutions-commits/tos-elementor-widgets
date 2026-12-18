/* Register TOS Popup Button as a native Elementor nested element. */
(function($){'use strict';
var TYPE='toaew-popup-button',registered=false,attempts=0,instance=null;
function base(){var t=window.elementor&&elementor.modules&&elementor.modules.elements?elementor.modules.elements.types:null;return t&&t.NestedElementBase?t.NestedElementBase:null;}
function view(){if(!window.$e||!$e.components){return null;}var c=$e.components.get('nested-elements');return c&&c.exports&&c.exports.NestedView?c.exports.NestedView:null;}
function ready(){var r=window.$e&&$e.components?$e.components.get('nested-elements/nested-repeater'):null;return !!(window.elementor&&elementor.elementsManager&&base()&&view()&&r&&r.exports&&r.exports.NestedModelBase);}
function defaults(){if(!window.elementor){return;}elementor.widgetsCache=elementor.widgetsCache||{};var d={elements:[{elType:'container',settings:{_title:'Popup Content',content_width:'full'}}],elements_title:'Popup Content',elements_placeholder_selector:'.toaew-popup-button__content',child_container_placeholder_selector:'',repeater_title_setting:'_title'};var c=elementor.widgetsCache[TYPE];if(!c){elementor.widgetsCache[TYPE]={support_nesting:true,support_improved_repeaters:false,defaults:d};}else{c.support_nesting=true;if(!c.defaults||!Array.isArray(c.defaults.elements)||!c.defaults.elements.length){c.defaults=$.extend({},d,c.defaults||{});}}}
function build(){if(instance){return true;}var B=base(),V=view();if(!B||!V){return false;}class PopupButtonView extends V{getChildViewContainer(parent,child){var c=parent.$el.find('.toaew-popup-button__content').first();return c.length?c:super.getChildViewContainer(parent,child);}onRender(){super.onRender();if(window.elementorFrontend&&elementorFrontend.isEditMode&&elementorFrontend.isEditMode()){this.$el.addClass('toaew-popup-button--edit');}}}class PopupButtonType extends B{getType(){return TYPE;}getView(){return PopupButtonView;}}instance=new PopupButtonType();return true;}
function patchModels(){if(!window.$e||!$e.components||!$e.components.get('document')){return;}var c=$e.components.get('document');if(!c.document||!c.document.container){return;}function walk(x){if(!x){return;}if(x.model&&TYPE===x.model.get('widgetType')){defaults();x.model.config=x.model.config||elementor.widgetsCache[TYPE];if(!x.model.config.defaults){x.model.config.defaults=elementor.widgetsCache[TYPE].defaults;}}if(x.children){x.children.forEach(walk);}}walk(c.document.container);}
function register(){if(registered){patchModels();return true;}if(!ready()||!build()){return false;}defaults();elementor.elementsManager.registerElementType(instance);registered=true;patchModels();return true;}
window.toaewPopupButtonRegister=register;

// Elementor's editor UI lives in the parent document, but the rendered widget
// lives in a preview iframe. Rebind after every iframe navigation so clicks
// are never attached to an obsolete preview document.
var previewDocument=null;
function closestElement(target,selector){
	if(!target){return null;}
	if(target.nodeType!==1){target=target.parentElement;}
	return target&&target.closest?target.closest(selector):null;
}
function closeEditorPopup(root){
	if(!root){return;}
	root.classList.remove('toaew-popup-button--editor-open');
	root.classList.add('toaew-popup-button--editor-closed');
	var overlay=root.querySelector('.toaew-popup-button__overlay');
	if(overlay){overlay.classList.remove('is-open');overlay.hidden=true;}
	var trigger=root.querySelector('.toaew-popup-button__trigger');
	if(trigger){trigger.setAttribute('aria-expanded','false');}
}
function bindPreviewClicks(){
	var frame=document.getElementById('elementor-preview-iframe');
	if(!frame){return false;}
	var doc=frame.contentDocument;
	if(!doc||!doc.documentElement||!doc.body){return false;}
	if(previewDocument===doc){return true;}
	previewDocument=doc;
	doc.addEventListener('click',function(event){
		var closeButton=closestElement(event.target,'.toaew-popup-button__close');
		if(closeButton){
			var closeRoot=closeButton.closest('.toaew-popup-button');
			if(closeRoot){event.preventDefault();event.stopImmediatePropagation();closeEditorPopup(closeRoot);}
			return;
		}
		var overlayClick=closestElement(event.target,'.toaew-popup-button__overlay');
		if(overlayClick&&event.target===overlayClick&&overlayClick.getAttribute('data-close-overlay')!=='no'){
			var overlayRoot=overlayClick.closest('.toaew-popup-button');
			if(overlayRoot){event.preventDefault();event.stopImmediatePropagation();closeEditorPopup(overlayRoot);}
			return;
		}
		var trigger=closestElement(event.target,'.toaew-popup-button__trigger');
		if(!trigger){return;}
		var root=trigger.closest('.toaew-popup-button');
		if(!root){return;}
		event.preventDefault();
		event.stopImmediatePropagation();
		doc.querySelectorAll('.toaew-popup-button--editor-open').forEach(function(openRoot){
			if(openRoot!==root){closeEditorPopup(openRoot);}
		});
		if(root.classList.contains('toaew-popup-button--editor-open')){
			closeEditorPopup(root);
			return;
		}
		root.classList.remove('toaew-popup-button--editor-closed');
		root.classList.add('toaew-popup-button--editor-open');
		var overlay=root.querySelector('.toaew-popup-button__overlay');
		if(overlay){overlay.hidden=false;overlay.classList.add('is-open');}
		trigger.setAttribute('aria-expanded','true');
	},true);
	doc.addEventListener('keydown',function(event){
		if(event.key!=='Escape'){return;}
		var openRoot=doc.querySelector('.toaew-popup-button--editor-open');
		if(openRoot&&openRoot.getAttribute('data-close-escape')!=='no'){closeEditorPopup(openRoot);}
	},true);
	return true;
}
function bindPreviewWhenReady(){bindPreviewClicks();}
function watchPreviewFrame(){
	var frame=document.getElementById('elementor-preview-iframe');
	if(frame&&!frame.__toaewPopupLoadBound){
		frame.__toaewPopupLoadBound=true;
		frame.addEventListener('load',function(){previewDocument=null;bindPreviewClicks();});
	}
	bindPreviewClicks();
}
if(window.elementor&&elementor.on){elementor.on('preview:loaded',watchPreviewFrame);}
$(window).on('elementor:init elementor:loaded elementor/preview:loaded',watchPreviewFrame);
watchPreviewFrame();
// Keep checking because Elementor can replace/navigate the iframe without
// firing the editor's preview event consistently across versions.
window.setInterval(watchPreviewFrame,500);

function boot(){if(register()||attempts++>120){return;}window.setTimeout(boot,50);}
var w=window.elementorCommon&&elementorCommon.elements&&elementorCommon.elements.$window?elementorCommon.elements.$window:$(window);w.on('elementor/nested-element-type-loaded elementor/init-components',boot);$(window).on('elementor:init elementor:loaded elementor/preview:loaded',boot);boot();
}(jQuery));
