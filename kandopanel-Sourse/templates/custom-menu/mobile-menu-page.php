<?php
defined( 'ABSPATH' ) || exit( 'No Access!' );
?>
<div class="wrap kpma" style="margin:10px 42px 5px 20px;">
	<style>
        @font-face{font-family:'FontAwesome';font-style:normal;font-weight:300;font-display:block;
            src:url("<?php echo SAMYAR_DIR_FONT; ?>/fontawesome/fontawesome/fa-light-300.woff2") format("woff2"),
            url("<?php echo SAMYAR_DIR_FONT; ?>/fontawesome/fontawesome/fa-light-300.woff") format("woff")}
        .kpma .fal{font-family:'FontAwesome'!important;font-weight:300;font-style:normal}
        @font-face{font-family:"KpVazir";font-style:normal;font-weight:100 900;font-display:swap;
            src:url("<?php echo esc_url( SAMYAR_DIR_FONT . '/vazir/Vazir-Variable.woff2' ); ?>") format("woff2"),
            url("<?php echo esc_url( SAMYAR_DIR_FONT . '/vazir/Vazir.woff2' ); ?>") format("woff2"),
            url("<?php echo esc_url( SAMYAR_DIR_FONT . '/vazir/Vazir.woff' ); ?>") format("woff")}
        .kpma,.kpma input,.kpma select,.kpma textarea,.kpma button,.kpma .uk-input,.kpma .uk-select,.kpma .uk-textarea,.kpma .uk-button,.uk-notification,#kpma-modal{font-family:"KpVazir",Tahoma,sans-serif!important}
        .kpma h3,.kpma h4{font-family:"KpVazir",Tahoma,sans-serif!important;font-weight:600}
        .kpma h4{margin:26px 0 12px}
        .kpma-preview{display:flex;gap:4px;justify-content:space-around;max-width:420px;padding:10px 8px;border-radius:22px;background:#fff;box-shadow:0 4px 18px rgba(0,0,0,.12);border:1px solid #eee}
        .kpma-pi{display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;min-width:0;color:#8a8fa3;font-size:11px}
        .kpma-pi svg{width:20px;height:20px}
        .kpma-pi span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
        .kpma-pi.is-admin{opacity:.55}
        .kpma-pi-more{cursor:pointer}
        .kpma-pi-more.is-open{color:#1e2f9d}
        .kpma-more-panel{display:none;flex-wrap:wrap;gap:10px 4px;max-width:420px;padding:12px 8px;margin-bottom:8px;border-radius:18px;background:#fff;box-shadow:0 4px 18px rgba(0,0,0,.12);border:1px solid #eee}
        .kpma-more-panel.is-open{display:flex}
        .kpma-more-panel .kpma-pi{flex:0 0 calc(25% - 4px)}
        .kpma-list{margin:0;padding:0;list-style:none}
        .kpma-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px;margin-bottom:8px;border:1px solid #e5e5e5;border-radius:10px;background:#fff}
        .kpma-row.is-off{opacity:.55}
        .kpma-row.is-missing{border-color:#f0506e}
        .kpma-handle{cursor:move;color:#999;display:inline-flex;align-items:center;padding:4px}
        .kpma-handle svg{pointer-events:none}
        .kpma-mv{display:inline-flex;flex-direction:column;gap:2px}
        .kpma-mv button{border:1px solid #e5e5e5;background:#fff;border-radius:6px;width:24px;height:20px;padding:0;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#555}
        .kpma-mv button:hover{border-color:#1e2f9d;color:#1e2f9d}
        .kpma-placeholder{height:62px;margin-bottom:8px;border:2px dashed #1e2f9d;border-radius:10px;background:#eef1ff}
        .kpma-spin{display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:kpma-r .7s linear infinite;vertical-align:-2px;margin-inline-end:6px}
        @keyframes kpma-r{to{transform:rotate(360deg)}}
        .kpma-icon{display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;border:1px dashed #bbb;border-radius:8px;background:#f8f8f8;cursor:pointer;padding:0}
        .kpma-icon svg{width:20px;height:20px}
        .kpma-row .kpma-title{width:170px}
        .kpma-row .kpma-url{flex:1;min-width:180px}
        .kpma-chk{white-space:nowrap;font-size:12px;display:inline-flex;align-items:center;gap:8px;cursor:pointer;margin:0}
        .kpma-switch{position:relative;display:inline-block;flex:0 0 auto;width:44px;height:24px;margin:0}
        .kpma-switch-input{position:absolute;inset:0;z-index:2;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
        .kpma-switch-ui{position:absolute;inset:0;background:#ccd0d6;border-radius:24px;transition:background .2s}
        .kpma-switch-ui::before{content:"";position:absolute;top:3px;inset-inline-start:3px;width:18px;height:18px;background:#fff;border-radius:50%;box-shadow:0 1px 3px rgba(0,0,0,.25);transition:inset-inline-start .2s}
        .kpma-switch-input:checked + .kpma-switch-ui{background:#EF394E}
        .kpma-switch-input:checked + .kpma-switch-ui::before{inset-inline-start:23px}
        .kpma-switch-input:focus-visible + .kpma-switch-ui{outline:2px solid #EF394E;outline-offset:2px}
        .kpma-del{border:0;background:none;color:#f0506e;cursor:pointer}
        .kpma-add,.kpma-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:14px}
        .kpma-add select{max-width:260px}
        .kpma-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(44px,1fr));gap:6px;max-height:220px;overflow:auto;margin-top:10px}
        .kpma-ic{display:flex;align-items:center;justify-content:center;height:44px;border:1px solid #eee;border-radius:8px;background:#fff;cursor:pointer;padding:0}
        .kpma-ic:hover{border-color:#1e2f9d}
        .kpma-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:6px}
        .kpma-head .uk-card-title{margin:0}
        .kpma-settings-btn{display:inline-flex;align-items:center;gap:6px;line-height:normal;padding:8px 14px;height:auto;min-height:0}
        @media (max-width:782px){
            .kpma{margin:10px 8px 5px 8px!important}
            .kpma .uk-card-body{padding:16px 12px}
            .kpma-row{gap:8px 10px;padding:10px}
            .kpma-handle{order:1}
            .kpma-mv{order:2}
            .kpma-icon{order:3}
            .kpma-row .kpma-title{order:4;flex:1 1 0;width:auto;min-width:0}
            .kpma-row .kpma-url{order:5;flex:1 1 100%;min-width:0;width:100%}
            .kpma-chk{order:6;flex:0 1 auto;gap:6px;font-size:11px}
            .kpma-del{order:7;margin-inline-start:auto;padding:4px}
            .kpma-add select{max-width:none;width:100%}
            .kpma-add .uk-button,.kpma-actions .uk-button{flex:1 1 100%;padding:0 10px}
            .kpma-preview{max-width:100%}
        }
	</style>

	<div class="uk-card uk-card-default uk-card-body">
		<div class="kpma-head">
			<h3 class="uk-card-title"><?php esc_html_e( 'Mobile menu', SAMYAR_TEXT_DOMAIN ); ?></h3>
			<a class="uk-button uk-button-default kpma-settings-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=samyar-settings#general' ) ); ?>">
				<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
				<?php esc_html_e( 'Mobile menu settings', SAMYAR_TEXT_DOMAIN ); ?>
			</a>
		</div>
		<p class="uk-text-muted"><?php esc_html_e( 'Choose which items appear in the mobile bottom menu, reorder them, add custom links and set custom icons.', SAMYAR_TEXT_DOMAIN ); ?></p>

		<h4><?php esc_html_e( 'Live preview', SAMYAR_TEXT_DOMAIN ); ?></h4>
		<div id="kpma-more-panel" class="kpma-more-panel"></div>
		<div id="kpma-preview" class="kpma-preview"></div>
		<div id="kpma-more-note" class="uk-text-small uk-text-muted uk-margin-small-top"></div>

		<h4><?php esc_html_e( 'Menu items', SAMYAR_TEXT_DOMAIN ); ?></h4>
		<ul id="kpma-list" class="kpma-list"></ul>

		<div class="kpma-add">
			<select id="kpma-choice" class="uk-select"></select>
			<button type="button" id="kpma-add-panel" class="uk-button uk-button-default"><?php esc_html_e( 'Add panel item', SAMYAR_TEXT_DOMAIN ); ?></button>
			<button type="button" id="kpma-add-custom" class="uk-button uk-button-default"><?php esc_html_e( 'Add custom link', SAMYAR_TEXT_DOMAIN ); ?></button>
		</div>

		<div class="kpma-actions">
			<button type="button" id="kpma-save" class="uk-button uk-button-primary"><?php esc_html_e( 'Save changes', SAMYAR_TEXT_DOMAIN ); ?></button>
			<button type="button" id="kpma-reset" class="uk-button uk-button-danger"><?php esc_html_e( 'Reset to default', SAMYAR_TEXT_DOMAIN ); ?></button>
			<a class="uk-button uk-button-text" href="<?php echo esc_url( admin_url( 'admin.php?page=samyar-settings' ) ); ?>"><?php esc_html_e( 'Appearance settings (colors, radius, bar slots)', SAMYAR_TEXT_DOMAIN ); ?></a>
		</div>
	</div>

	<div id="kpma-modal" uk-modal>
		<div class="uk-modal-dialog uk-modal-body">
			<h3 class="uk-modal-title"><?php esc_html_e( 'Choose icon', SAMYAR_TEXT_DOMAIN ); ?></h3>
			<input type="text" id="kpma-search" class="uk-input" placeholder="<?php esc_attr_e( 'Search icons…', SAMYAR_TEXT_DOMAIN ); ?>">
			<div id="kpma-grid" class="kpma-grid"></div>
			<h4><?php esc_html_e( 'Custom SVG icon', SAMYAR_TEXT_DOMAIN ); ?></h4>
			<textarea id="kpma-svg" class="uk-textarea" rows="5" dir="ltr" placeholder="<svg viewBox=&quot;0 0 24 24&quot; ...>"></textarea>
			<p class="uk-margin-small-top uk-text-right">
				<button type="button" id="kpma-icon-default" class="uk-button uk-button-default"><?php esc_html_e( 'Default icon', SAMYAR_TEXT_DOMAIN ); ?></button>
				<button type="button" id="kpma-svg-apply" class="uk-button uk-button-primary"><?php esc_html_e( 'Apply', SAMYAR_TEXT_DOMAIN ); ?></button>
			</p>
		</div>
	</div>
</div>