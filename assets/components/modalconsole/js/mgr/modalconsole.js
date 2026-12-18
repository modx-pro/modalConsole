let modalConsole = function (config) {
	config = config || {};
	modalConsole.superclass.constructor.call(this, config);
};
Ext.extend(modalConsole, Ext.Component, {
	window: null,
	dialog: {},
	combo: {},
	label: null,
	config: {},
	keys: [],
	current: 0,
	result: '',
	fileName: '',
	init: false,
	toggle: function(){
		if (!this.window) {
			this.window = MODx.load({
				xtype: 'modalconsole-window',
				url: this.config.connectorUrl
			});
			if (this.window.getHeight() < 200) {
				this.window.setHeight(document.body.clientHeight-55);
			}
			this.window.el.setTop(-this.window.getHeight());
			this.window._modalVisible = false;
		}
		if (!this.window._modalVisible) {
			this.window._modalVisible = true;
			const open = function () {
				if (!modalConsole.window._modalVisible) return;
				modalConsole.window.show();
				modalConsole.window.el.addClass('visible').setOpacity(1, {duration: .7, easing: 'easeIn'});
			};
			// MODx.Window hides with a 250 ms CSS animation; wait for it.
			if (this.window.el.hasClass('zoom-out')) {
				open.defer(260);
			} else {
				open();
			}
			// this.window.editor.getEl().focus(1000);
		} else {
			this.window._modalVisible = false;
			this.window.el.removeClass('visible').setOpacity(0.5, {
				duration: .7,
				easing: 'easeIn',
				callback: function () {
					if (!modalConsole.window._modalVisible) {
						modalConsole.window.hide();
					}
				}
			}).setTop(-this.window.getHeight());
		}
	},

});

modalConsole = new modalConsole();

/** ************************************************ **/

let modalConsoleWindow = function (config) {
	config = config || {};

	Ext.applyIf(config, {
		// renderTo: 'modx-body-tag',
		renderTo: 'modx-container',
		title: _('modalconsole'),
		id: 'modalconsole-window',
		width: 950,
		minHeight: 200,
		minWidth: 300,
		autoScroll: false,
		// closeAction: 'hide',
		hideMode: 'display',
		tools: [],
		tbar: [{
			xtype: 'button',
			id: 'modalconsole-open',
			cls: 'toolbar-btn',
			text: '<i class="icon icon-folder-open-o"></i>',
			tooltipType: 'title',
			tooltip: _('modalconsole_btn_open'),
			disabled: false,
			handler: function () {
				this.openFile();
			},
			scope: this
		}, {
			xtype: 'button',
			cls: 'toolbar-btn',
			id: 'modalconsole-save',
			text: '<i class="icon icon-save"></i>',
			tooltipType: 'title',
			tooltip: _('modalconsole_btn_save'),
			disabled: false,
			handler: function () {
				this.saveFile();
			},
			scope: this
		}, {
			xtype: 'button',
			cls: 'toolbar-btn',
			id: 'modalconsole-clear',
			text: '<i class="icon icon-eraser"></i>',
			tooltipType: 'title',
			tooltip: _('modalconsole_btn_clear'),
			handler: function () {
				this.clearContent();
			},
			scope: this
		}, {
			xtype: 'tbspacer',
			width: 10
		}, {
			xtype: 'button',
			cls: 'toolbar-btn',
			id: 'modalconsole-collapse',
			text: '<i class="icon icon-columns"></i>',
			tooltipType: 'title',
			tooltip: _('modalconsole_btn_collapse'),
			handler: function() {this.collapsePanel();},
			scope: this
		}, {
			xtype: 'tbspacer',
			width: 10
		}, {
			xtype: 'button',
			cls: 'toolbar-btn',
			id: 'modalconsole-history-prev',
			text: '<i class="icon icon-arrow-left"></i>',
			tooltipType: 'title',
			tooltip: _('modalconsole_btn_history_prev'),
			handler: function() {this.historyPrev();},
			disabled: true,
			scope: this
		}, {
			xtype: 'button',
			cls: 'toolbar-btn',
			id: 'modalconsole-history-next',
			text: '<i class="icon icon-arrow-right"></i>',
			tooltipType: 'title',
			tooltip: _('modalconsole_btn_history_next'),
			disabled: true,
			handler: function() {this.historyNext();},
			scope: this
		}, {
			xtype: 'button',
			cls: 'toolbar-btn',
			id: 'modalconsole-history-clear',
			text: '<i class="icon icon-trash"></i>',
			tooltipType: 'title',
			tooltip: _('modalconsole_btn_history_clear'),
			disabled: !!modalConsole.keys.length,
			handler: function() {this.clearHistory();},
			scope: this
		}, {
			xtype: 'xcheckbox',
			boxLabel: _('modalconsole_save_code'),
			// boxLabel: 'Сохранить код',
			cls: 'toolbar-checkbox',
			id: 'modalconsole-save-code',
			disabled: !(Number(modalConsole.config.limit) > 0),
			checked: this.initSaveCodeState(),
			listeners: {
				check: function(o, value) {
					this.setSaveCodeState(value);
				},
				scope: this
			}
		}, '->', {
			xtype: 'xcheckbox',
			boxLabel: _('modalconsole_format_result'),
			cls: 'toolbar-checkbox',
			id: 'modalconsole-format-result',
			checked: this.initFormatResultState(),
			listeners: {
				check: function(o, value) {
					if (modalConsole.result) {
						this.resultPanel.update(this.formatResult(modalConsole.result));
					} else {
						this.setEmptyResult();
					}
					this.setFormatResultState(value);
				},
				scope: this
			}
		}],
		items: [{
			xtype: 'panel',
			// hideLabel: true,
			id: 'modalconsole-console',
			height: 400,
			autoWidth: true,
			// autoHeight: true,
			layout: 'border',
			items: [{
				region: 'center',
				id: 'modalconsole-code',
				// autoScroll: true,
				// unstyled: true,
				bodyStyle: 'background-color:#fff;',
				items: [{
					xtype: Ext.ComponentMgr.types['modx-texteditor'] ? 'modx-texteditor' : 'textarea',
					// xtype: 'textarea',
					editor: null,
					id: 'modalconsole-editor',
					mimeType: 'application/x-php',
					height: '100%',
					value: this.getHistory(),
					enableKeyEvents: true,
					listeners: {
						keydown: function(editor, e) {
							if (e.ctrlKey && Ext.EventObject.getKey() == Ext.EventObject.ENTER) {
								this.execute();
							}
						},
						scope: this
					}
				}]
				//width: 400
			}, {
				// title: '',
				region: 'east',
				id: 'modalconsole-result',
				width: 450,
				split: true,
				collapsible: false,
				minSize: 100,
				bodyStyle: 'background-color:#fafafa;',
				listeners:{
					"render": {
						fn: function(el) {
							el.getUpdater().on('update',function(result, response) {
								try {
									let rObject;
									try {
										rObject = JSON.parse(response.responseText);
									} catch (Error) {
										el.update(Ext.util.Format.htmlEncode(response.responseText));
										console.warn(Error.message);
										return;
									}
									if (rObject.success) {
										modalConsole.result = rObject.output;
										const output = this.formatResult(modalConsole.result);
										el.update(output);
									} else {
										const message = Ext.util.Format.htmlEncode(rObject.message || '');
										const extra = rObject.output ? Ext.util.Format.htmlEncode(rObject.output) : '';
										// Keep the raw text: formatResult() escapes it on every render.
										modalConsole.result = rObject.message || '';
										el.update(extra ? extra + '\n' + message : message);
										MODx.msg.alert(_('error'), message, Ext.emptyFn);
									}
									// Если код новый
									if (rObject.keys) {
										// The server is the source of truth for the history state.
										modalConsole.keys = rObject.keys;
										modalConsole.current = rObject.keys.length - 1;
										Ext.getCmp('modalconsole-history-next').disable();
										(rObject.keys.length > 0) ? Ext.getCmp('modalconsole-history-clear').enable() : Ext.getCmp('modalconsole-history-clear').disable();
										(rObject.keys.length > 1) ? Ext.getCmp('modalconsole-history-prev').enable() : Ext.getCmp('modalconsole-history-prev').disable();
									}
									if (rObject.profile) this.parseProfile(rObject);
									if (el.collapsed) el.toggleCollapse();
								} finally {
									this.finishExecution();
								}
							}, this);
							el.getUpdater().on('failure', function (updater, response) {
								const status = response && response.status
									? (response.status + ' ' + (response.statusText || '')).trim()
									: '';
								const message = _('error') + (status ? ': ' + status : '');
								el.update('<div class="modalconsole-empty">' + Ext.util.Format.htmlEncode(message) + '</div>');
								this.finishExecution();
							}, this);
							this.applyResultWrapClass();
							if (!el.body.dom.innerHTML.trim()) this.setEmptyResult();
						}
					}
					,scope: this
				}
			}],
			listeners:{
				"beforerender": {
					fn: function(el){
						//el.setHeight(this.getHeight()-113);
					}
				}
				,scope: this
			}
			// height: 550,
		}],
		buttonAlign: "left",
		buttons: [{
			xtype: 'modalConsole-profile-label',
			id: 'modalconsole-result-queries',
			tagTitle: _('modalconsole_profile_queries_title'),
			profileName: _('modalconsole_profile_queries'),
			initValue: '0'
		}, {
			xtype: 'modalConsole-profile-label',
			id: 'modalconsole-result-time',
			tagTitle: _('modalconsole_profile_time_title'),
			profileName: _('modalconsole_profile_time'),
			initValue: '0 ms / 0 ms / 0 ms'
		}, {
			xtype: 'modalConsole-profile-label',
			id: 'modalconsole-result-memory',
			tagTitle: _('modalconsole_profile_memory_title'),
			profileName: _('modalconsole_profile_memory'),
			initValue: '0 B / 0 B'
		}, '->' , {
			xtype: 'xcheckbox',
			boxLabel: _('modalconsole_wrap_lines'),
			cls: 'toolbar-checkbox',
			id: 'modalconsole-wrap-lines',
			checked: this.initWrapLinesState(),
			listeners: {
				check: function(o, value) {
					this.setWrapLinesState(value);
					this.applyResultWrapClass();
				},
				scope: this
			}
		}, {
			text: _("modalconsole_close") ? _("modalconsole_close") : 'Close',
			cls: 'modalconsole-window-btn',
			handler: function () {modalConsole.toggle();},
			scope: this
		}, {
			text: _("modalconsole_btn_execute") ? _("modalconsole_btn_execute") : 'Execute',
			cls: 'modalconsole-window-btn modalconsole-exec-btn',
			id: 'modalconsole-execute',
			handler: function () {this.execute();},
			tooltipType: 'title',
			tooltip: '<ctrl>+<Enter>',
			scope: this
		}],
		keys: [{
			key: Ext.EventObject.ESC,
			shift: false,
			fn: function () {
				modalConsole.toggle();
			},
			scope: this
		}],
		// The key map above is the only ESC handler.
		onEsc: Ext.emptyFn,
		listeners: {
			'maximize': function (w) {
				w.el.setTop(55);
			},
			'hide': function () {
				// Keep the toggle state in sync when the window is hidden by Ext.
				if (modalConsole.window) {
					modalConsole.window._modalVisible = false;
					modalConsole.window.el.removeClass('visible').setOpacity(1);
				}
			},
			'beforerender': function(w) {
				this.codePanel = Ext.getCmp('modalconsole-code');
				this.editor = Ext.getCmp('modalconsole-editor');
				this.resultPanel = Ext.getCmp('modalconsole-result');
			},
			'resize': function(o,w,h) {
				let p = Ext.getCmp('modalconsole-console');
				if (p) {
					p.setHeight(h-113);
					if (this.editor && this.editor.editor) this.editor.editor.resize();
				}
			}
		}
	});
	modalConsoleWindow.superclass.constructor.call(this, config);
};
Ext.extend(modalConsoleWindow, MODx.Window, {
	profileKeys: ['queries', 'time', 'memory'],
	executing: false,
	init: function(response) {
		switch (response.keys.length) {
			case 0:
				Ext.getCmp('modalconsole-history-clear').disable();
			case 1:
				Ext.getCmp('modalconsole-history-prev').disable();
				break;
			default:
				Ext.getCmp('modalconsole-history-prev').enable();
				modalConsole.keys = response.keys;
				modalConsole.current = response.keys.length - 1;
		}
		/*if (response.keys.length <= 1) {
			Ext.getCmp('modalconsole-history-prev').disable();
		} else {
			Ext.getCmp('modalconsole-history-prev').enable();
			modalConsole.keys = response.keys;
			modalConsole.current = response.keys.length - 1;
		}*/
		modalConsole.init = true;
	},
	getHistory: function(key) {
		MODx.Ajax.request({
			url: modalConsole.config.connectorUrl,
			params: {
				action: 'gethistory',
				key: key = key || ''
			},
			listeners: {
				success: {
					fn: function(response) {
						if (response.success) {
							if (!modalConsole.init) this.init(response);
							this.editor.setValue(response.code);
						} else {
							this.resultPanel.update(Ext.util.Format.htmlEncode(response.message));
						}
					},
					scope: this
				},
				failure: function(response) {console.log(response);}
			}
		});
		return "<?php\n"
	},
	collapsePanel: function(){
		this.resultPanel.toggleCollapse();
	},
	clearContent: function(){
		this.editor.setValue('<?php\n');
		this.setEmptyResult();
		modalConsole.result = '';
		this.resetProfile();
	},
	resetProfile: function(){
		this.profileKeys.forEach(function (key) {
			const p = Ext.getCmp('modalconsole-result-' + key);
			if (p) p.parseData().update(p.html);
		});
	},
	historyPrev: function(){
		Ext.getCmp('modalconsole-history-next').enable();
		modalConsole.current--;
		if (modalConsole.current == 0) {
			Ext.getCmp('modalconsole-history-prev').disable();
		}
		this.getHistory(modalConsole.keys[modalConsole.current]);
	},
	historyNext: function(){
		Ext.getCmp('modalconsole-history-prev').enable();
		modalConsole.current++;
		if (modalConsole.current >= modalConsole.keys.length - 1) {
			Ext.getCmp('modalconsole-history-next').disable();
		}
		this.getHistory(modalConsole.keys[modalConsole.current]);
	},
	clearHistory: function(){
		MODx.Ajax.request({
			url: modalConsole.config.connectorUrl,
			params: {
				action: 'clearhistory'
			},
			listeners: {
				success: {
					fn: function(response) {
						if (response.success) {
							Ext.getCmp('modalconsole-history-prev').disable();
							Ext.getCmp('modalconsole-history-next').disable();
							Ext.getCmp('modalconsole-history-clear').disable();
							modalConsole.keys = [];
							modalConsole.current = 0;
							this.editor.setValue('<?php\n');
							this.setEmptyResult();
							modalConsole.result = '';
							this.resetProfile();
						} else {
							MODx.msg.alert(_('error'), Ext.util.Format.htmlEncode(response.message), Ext.emptyFn);
							// this.resultPanel.update(response.message);
						}
					},
					scope: this
				},
				failure: {
					fn: function (response) {
						MODx.msg.alert(_('error'), Ext.util.Format.htmlEncode(response.message), Ext.emptyFn);
					}
				}
			}
		});
	},
	getCode: function() {
		return this.editor.getValue().trim();
	},
	execute: function() {
		if (this.executing) {
			return;
		}
		const code = this.getCode();
		if (!code) {
			return;
		}
		this.executing = true;
		const btn = Ext.getCmp('modalconsole-execute');
		if (btn) btn.disable();
		if (this.resultPanel.el) this.resultPanel.el.mask(_('modalconsole_working'));
		let updater = this.resultPanel.getUpdater();
		// 5 minutes: long scripts are fine, a hung request cannot block the console forever.
		updater.timeout = 300000;
		updater.update({
			url: modalConsole.config.connectorUrl,
			params:{
				action: 'exec',
				code: code,
				save: +this.getSaveCodeState()
			}
		});
	},
	finishExecution: function() {
		this.executing = false;
		if (this.resultPanel.el) this.resultPanel.el.unmask();
		const btn = Ext.getCmp('modalconsole-execute');
		if (btn) btn.enable();
	},
	setEmptyResult: function() {
		this.resultPanel.update('<div class="modalconsole-empty">' + _('modalconsole_result_empty') + '</div>');
	},
	parseProfile: function (result) {
		this.profileKeys.forEach(function (key) {
			const pItem = Ext.getCmp('modalconsole-result-' + key);
			if (pItem && result.profile[key] !== undefined) {
				pItem.parseData(result.profile[key]).update(pItem.html);
			}
		});
	},
	initSaveCodeState: function() {
		let state = Ext.util.Cookies.get('modalconsoleSaveCode');
		if (state === null) {
			// state = !!modalConsole.config.limit;
			// Ext.util.Cookies.set('modalconsoleSaveCode', +state);
			state = this.setSaveCodeState(!!modalConsole.config.limit);
		}
		return +state;
	},
	getSaveCodeState: function() {
		return Ext.getCmp('modalconsole-save-code').checked;
	},
	setSaveCodeState: function(state) {
		Ext.util.Cookies.set('modalconsoleSaveCode', +state);
		return state;
	},
	initFormatResultState: function() {
		let state = Ext.util.Cookies.get('modalconsoleFormatResult');
		if (state === null) {
			state = this.setFormatResultState(true);
		}
		return +state;
	},
	getFormatResultState: function() {
		return Ext.getCmp('modalconsole-format-result').checked;
	},
	setFormatResultState: function(state) {
		Ext.util.Cookies.set('modalconsoleFormatResult', +state);
		return state;
	},
	initWrapLinesState: function() {
		let state = Ext.util.Cookies.get('modalconsoleWrapLines');
		if (state === null) {
			state = this.setWrapLinesState(true);
		}
		return +state;
	},
	getWrapLinesState: function() {
		let c = Ext.getCmp('modalconsole-wrap-lines');
		if (c && c.checked !== undefined) {
			return c.checked;
		}
		let s = Ext.util.Cookies.get('modalconsoleWrapLines');
		if (s === null) {
			return true;
		}
		return +s !== 0;
	},
	setWrapLinesState: function(state) {
		Ext.util.Cookies.set('modalconsoleWrapLines', +state);
		return state;
	},
	applyResultWrapClass: function() {
		let p = this.resultPanel || Ext.getCmp('modalconsole-result');
		if (!p || !p.getEl()) {
			return;
		}
		if (this.getWrapLinesState()) {
			p.addClass('modalconsole-result--wrap');
		} else {
			p.removeClass('modalconsole-result--wrap');
		}
	},
	formatResult: function (output) {
		const text = Ext.util.Format.htmlEncode(output == null ? '' : String(output));
		return this.getFormatResultState() ? '<pre>' + text + '</pre>' : text;
	},
	openFile: function() {
		if (this.dialog) this.dialog.destroy();
		this.dialog = MODx.load({
			xtype: 'modalconsole-openfile-dialog',
			// id: Ext.id(),
			listeners: {
				success: {
					fn: function (response) {
						if (response.a.result.success) {
							const code = response.a.result.message ? response.a.result.message : '<?php\n';
							this.editor.setValue(code);
						} else {
							MODx.msg.alert(_('error'), Ext.util.Format.htmlEncode(response.a.result.message), Ext.emptyFn);
						}
					}, scope: this
				},
				failure: {
					fn: function(r){}, scope: this
				}
			}
		});
		this.dialog.show(Ext.EventObject.target);
	},
	saveFile: function() {
		Ext.MessageBox.prompt(_('save'), _('modalconsole_enter_filename'), function(res, input) {
			if (res == 'ok') {
				this.doSave(input, false);
			}
		}, this, false, modalConsole.fileName || '');
	},
	doSave: function(fileName, overwrite) {
		MODx.Ajax.request({
			url: modalConsole.config.connectorUrl,
			params: {
				action: 'savefile',
				code: this.getCode(),
				filename: fileName,
				overwrite: overwrite ? 1 : 0
			},
			listeners: {
				success: {
					fn: this.handleSaveResponse,
					scope: this
				},
				failure: {
					// MODx.Ajax shows the error itself, an alert here would duplicate it.
					fn: function (response) {}
				}
			}
		});
	},
	handleSaveResponse: function(response) {
		if (response.object && response.object.exists) {
			const question = _('modalconsole_confirm_overwrite') + ' ' + response.object.filename;
			Ext.MessageBox.confirm(_('warning'), Ext.util.Format.htmlEncode(question), function (btn) {
				if (btn === 'yes') this.doSave(response.object.filename, true);
			}, this);
			return;
		}
		if (response.success) {
			modalConsole.fileName = response.object && response.object.filename
				? response.object.filename
				: (response.filename || '');
			MODx.msg.status({
				title: _('success'),
				message: Ext.util.Format.htmlEncode(response.message || _('modalconsole_saved')),
				dontHide: false
			});
			const combo = Ext.getCmp('modalconsole-combo-files');
			if (combo && combo.store) combo.store.reload();
		} else {
			MODx.msg.alert(_('error'), Ext.util.Format.htmlEncode(response.message), Ext.emptyFn);
		}
	}
});

Ext.reg('modalconsole-window', modalConsoleWindow);

/** ******************************************************* **/
modalConsole.label = function(config) {
	config = config || {};
	Ext.applyIf(config,{
		tag: 'span',
		tagCls: 'profile-item',
		listeners:{
			"beforerender": {
				fn: function(el){
					el.parseData()
				}
			}
			,scope: this
		}
	});
	modalConsole.label.superclass.constructor.call(this,config);
};
Ext.extend(modalConsole.label, Ext.form.Label, {
	parseData: function (value) {
		value = value || this.initValue;

		this.html = '{profileName}: <{tag} class="{class}" title="{title}">{value}</{tag}>'
			.replace('{profileName}', this.profileName)
			.replace(/{tag}/g, this.tag)
			.replace('{class}', this.tagCls)
			.replace('{title}', this.tagTitle)
			.replace('{value}', value);
		return this;
	}
});
Ext.reg('modalConsole-profile-label', modalConsole.label);

// Open File Dialog
modalConsole.dialog.OpenFile = function (config) {
	config = config || {};
	if (!config.id) {
		config.id = 'modalconsole-openfile-dialog';
	}
	Ext.applyIf(config, {
		title: _('modalconsole_file'),
		width: 400,
		modal: true,
		url: modalConsole.config.connectorUrl,
		action: 'loadfile',
		fields: [{
			xtype: 'modalconsole-combo-files',
			name: 'file',
			emptyText: _('modalconsole_select_file'),
			anchor: '100%'
		}],
		keys: [{
			key: Ext.EventObject.ENTER, shift: true, fn: function () {
				let fileName = Ext.getCmp('modalconsole-combo-files').getValue();
				modalConsole.fileName = fileName.replace(/\.php$/i, '');
				this.submit()
			}, scope: this
		}],
		buttons: [{
			text: _('modalconsole_btn_open'),
			id: config.id + '-load-btn',
			handler: function () {
				let fileName = Ext.getCmp('modalconsole-combo-files').getValue();
				modalConsole.fileName = fileName.replace(/\.php$/i, '');
				this.submit();
			},
			scope: this
		}, {
			text: _('close'),
			id: config.id + '-close-btn',
			handler: function () {
				this.hide();
			},
			scope: this
		}]
	});
	modalConsole.dialog.OpenFile.superclass.constructor.call(this, config);
};
Ext.extend(modalConsole.dialog.OpenFile, MODx.Window);
Ext.reg('modalconsole-openfile-dialog', modalConsole.dialog.OpenFile);

modalConsole.combo.Files = function(config) {
	config = config || {};
	Ext.applyIf(config,{
		id: 'modalconsole-combo-files',
		hideMode: 'offsets',
		autoScroll: true,
		maxHeight: 200,
		displayField: 'filename',
		valueField: 'filename',
		fields: ['filename'],
		hiddenName: 'file',
		editable: false,
		url: modalConsole.config.connectorUrl,
		baseParams: {
			action: 'getfiles'
		},
		store: new Ext.data.JsonStore({
			url: modalConsole.config.connectorUrl,
			root: 'results',
			totalProperty: 'total',
			fields: ['filename'],
			errorReader: MODx.util.JSONReader,
			baseParams: {
				action: 'getfiles'
			},
			remoteSort: config.remoteSort || false,
			autoDestroy: true,
			listeners: {
				'loadexception': {
					fn: function(o, trans, resp) {
						let message = _('error');
						try {
							const data = JSON.parse(resp.responseText);
							message = data.message || message;
						} catch (e) {
							console.warn(e.message);
						}
						MODx.msg.alert(_('error'), Ext.util.Format.htmlEncode(message), Ext.emptyFn);
					}}
			}
		})
	});
	modalConsole.combo.Files.superclass.constructor.call(this, config);
};
Ext.extend(modalConsole.combo.Files, MODx.combo.ComboBox);
Ext.reg('modalconsole-combo-files', modalConsole.combo.Files);

/** ***************************************************/
Ext.onReady(function() {
	let usermenuUl = document.getElementById("modx-user-menu"),
		firstLi = usermenuUl.firstChild,
		modalconsoleLi = document.createElement("LI"),
		title = _('modalconsole_open_console');

	modalconsoleLi.id = "modalconsole-li";
	modalconsoleLi.innerHTML = "<a id=\"modalconsole-link\" class=\"modalconsole\" href=\"javascript:;\" onclick=\"modalConsole.toggle()\" title=\""+ title +"\"><span><i class=\"icon icon-terminal\"></i></span></a>";
	usermenuUl.insertBefore(modalconsoleLi, firstLi);
});
