(function (wp) {
	'use strict';

	var blocks = wp.blocks;
	var blockEditor = wp.blockEditor;
	var components = wp.components;
	var element = wp.element;
	var serverSideRender = wp.serverSideRender;

	var __ = wp.i18n.__;
	var registerBlockType = blocks.registerBlockType;
	var createElement = element.createElement;
	var Fragment = element.Fragment;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var ToggleControl = components.ToggleControl;
	var RangeControl = components.RangeControl;
	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;
	var ColorPalette = components.ColorPalette;
	var BaseControl = components.BaseControl;
	var TabPanel = components.TabPanel;
	var Button = components.Button;
	var ServerSideRender = serverSideRender.default || serverSideRender;

	// Single Source of Truth for Design Defaults
	var BLOCK_DESIGN_DEFAULTS = {
		'post-meta': {
			fontSize: 14,
			textColor: '',
			accentColor: '#3a83f7',
			backgroundColor: '',
			borderColor: '',
			borderWidth: 0,
			borderRadius: 0,
			padding: '',
			margin: '',
			alignment: 'left',
			iconSize: 14,
			itemSpacing: 8
		},
		'content-info': {
			fontSize: 14,
			textColor: '',
			accentColor: '#3a83f7',
			backgroundColor: '',
			borderColor: '',
			borderWidth: 1,
			borderRadius: 6,
			padding: '',
			margin: '',
			alignment: 'left',
			iconSize: 14,
			itemSpacing: 12
		},
		'post-navigation': {
			fontSize: 14,
			textColor: '',
			accentColor: '#3a83f7',
			backgroundColor: '',
			borderColor: '',
			borderWidth: 1,
			borderRadius: 6,
			padding: '',
			margin: '',
			alignment: 'left',
			titleFontSize: 16,
			titleColor: '',
			thumbnailSize: 52,
			gap: 20,
			borderStyle: 'solid'
		}
	};

	// SVG Icon definitions using brand color #3a83f7.
	var iconPostMeta = {
		foreground: '#3a83f7',
		src: createElement(
			'svg',
			{ width: 24, height: 24, viewBox: '0 0 24 24', fill: 'none', xmlns: 'http://www.w3.org/2000/svg' },
			createElement('path', { d: 'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z', fill: '#3a83f7' }),
			createElement('path', { d: 'M7 7h10v2H7V7zm0 4h10v2H7v-2zm0 4h7v2H7v-2z', fill: '#3a83f7' })
		)
	};

	var iconContentInfo = {
		foreground: '#3a83f7',
		src: createElement(
			'svg',
			{ width: 24, height: 24, viewBox: '0 0 24 24', fill: 'none', xmlns: 'http://www.w3.org/2000/svg' },
			createElement('path', { d: 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z', fill: '#3a83f7' })
		)
	};

	var iconPostNavigation = {
		foreground: '#3a83f7',
		src: createElement(
			'svg',
			{ width: 24, height: 24, viewBox: '0 0 24 24', fill: 'none', xmlns: 'http://www.w3.org/2000/svg' },
			createElement('path', { d: 'M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z', fill: '#3a83f7' }),
			createElement('path', { d: 'M20 11H8v2h12v-2z', fill: '#3a83f7' })
		)
	};

	/**
	 * Compute inline CSS style object for instant React editor rendering without REST API delays.
	 *
	 * @param {Object} attributes Block attributes.
	 * @return {Object} Style object for useBlockProps.
	 */
	function buildBlockInlineStyles(attributes) {
		var fontSize = attributes.fontSize ? Math.max(14, attributes.fontSize) : 14;
		var styles = {
			'--mt-font-size': fontSize + 'px',
			'--mt-accent-color': attributes.accentColor || '#3a83f7',
			'--mt-alignment': attributes.alignment || 'left'
		};

		if (attributes.textColor) { styles['--mt-text-color'] = attributes.textColor; }
		if (attributes.backgroundColor) { styles['--mt-bg-color'] = attributes.backgroundColor; }
		if (attributes.borderColor) { styles['--mt-border-color'] = attributes.borderColor; }
		if (attributes.borderWidth !== undefined && attributes.borderWidth !== '') { styles['--mt-border-width'] = attributes.borderWidth + 'px'; }
		if (attributes.borderRadius !== undefined && attributes.borderRadius !== '') { styles['--mt-border-radius'] = attributes.borderRadius + 'px'; }
		if (attributes.padding) { styles['--mt-padding'] = attributes.padding; }
		if (attributes.margin) { styles['--mt-margin'] = attributes.margin; }
		if (attributes.iconSize) { styles['--mt-icon-size'] = attributes.iconSize + 'px'; }
		if (attributes.itemSpacing) { styles['--mt-item-spacing'] = attributes.itemSpacing + 'px'; }
		if (attributes.titleFontSize) { styles['--mt-title-font-size'] = Math.max(14, attributes.titleFontSize) + 'px'; }
		if (attributes.titleColor) { styles['--mt-title-color'] = attributes.titleColor; }
		if (attributes.thumbnailSize) { styles['--mt-thumbnail-size'] = attributes.thumbnailSize + 'px'; }
		if (attributes.gap) { styles['--mt-gap'] = attributes.gap + 'px'; }
		if (attributes.borderStyle) { styles['--mt-border-style'] = attributes.borderStyle; }

		return styles;
	}

	/**
	 * Prevent link click-through navigation inside Gutenberg editor canvas.
	 *
	 * @param {Object} event Click event.
	 */
	function handleEditorLinkClick(event) {
		if (event.target && typeof event.target.closest === 'function' && event.target.closest('a')) {
			event.preventDefault();
		}
	}

	/**
	 * Reusable Design Controls component for Toolkit blocks.
	 *
	 * @param {Object} props Block props.
	 * @param {string} blockSlug Block identifier ('post-meta', 'content-info', 'post-navigation').
	 * @param {Array|Object} extraControls Additional controls for specific block.
	 * @return {Object} React element.
	 */
	function renderCommonDesignControls(props, blockSlug, extraControls) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		function handleReset() {
			var defaults = BLOCK_DESIGN_DEFAULTS[blockSlug];
			if (defaults) {
				setAttributes(Object.assign({}, defaults));
			}
		}

		return createElement(
			PanelBody,
			{ title: __('Visual Styles', 'mysterythemes-toolkit'), initialOpen: true },
			createElement(RangeControl, {
				label: __('Font Size (px)', 'mysterythemes-toolkit'),
				value: attributes.fontSize || 14,
				min: 14,
				max: 36,
				step: 1,
				onChange: function (val) { setAttributes({ fontSize: Math.max(14, val || 14) }); }
			}),
			createElement(
				BaseControl,
				{ label: __('Text Color', 'mysterythemes-toolkit') },
				createElement(ColorPalette, {
					value: attributes.textColor || '',
					onChange: function (val) { setAttributes({ textColor: val || '' }); }
				})
			),
			createElement(
				BaseControl,
				{ label: __('Accent Color', 'mysterythemes-toolkit'), help: __('Default: #3a83f7', 'mysterythemes-toolkit') },
				createElement(ColorPalette, {
					colors: [
						{ name: __('Toolkit Accent', 'mysterythemes-toolkit'), color: '#3a83f7' },
						{ name: __('Black', 'mysterythemes-toolkit'), color: '#000000' },
						{ name: __('White', 'mysterythemes-toolkit'), color: '#ffffff' },
						{ name: __('Dark Gray', 'mysterythemes-toolkit'), color: '#333333' },
						{ name: __('Light Gray', 'mysterythemes-toolkit'), color: '#f5f5f5' }
					],
					value: attributes.accentColor || '#3a83f7',
					onChange: function (val) { setAttributes({ accentColor: val || '#3a83f7' }); }
				})
			),
			createElement(
				BaseControl,
				{ label: __('Background Color', 'mysterythemes-toolkit') },
				createElement(ColorPalette, {
					value: attributes.backgroundColor || '',
					onChange: function (val) { setAttributes({ backgroundColor: val || '' }); }
				})
			),
			createElement(
				BaseControl,
				{ label: __('Border Color', 'mysterythemes-toolkit') },
				createElement(ColorPalette, {
					value: attributes.borderColor || '',
					onChange: function (val) { setAttributes({ borderColor: val || '' }); }
				})
			),
			extraControls ? extraControls : null,
			createElement(RangeControl, {
				label: __('Border Width (px)', 'mysterythemes-toolkit'),
				value: attributes.borderWidth || 0,
				min: 0,
				max: 10,
				step: 1,
				onChange: function (val) { setAttributes({ borderWidth: val }); }
			}),
			createElement(RangeControl, {
				label: __('Border Radius (px)', 'mysterythemes-toolkit'),
				value: attributes.borderRadius || 0,
				min: 0,
				max: 50,
				step: 1,
				onChange: function (val) { setAttributes({ borderRadius: val }); }
			}),
			createElement(TextControl, {
				label: __('Padding', 'mysterythemes-toolkit'),
				help: __('e.g., 0.75rem 1rem or 12px', 'mysterythemes-toolkit'),
				value: attributes.padding || '',
				onChange: function (val) { setAttributes({ padding: val }); }
			}),
			createElement(TextControl, {
				label: __('Margin', 'mysterythemes-toolkit'),
				help: __('e.g., 1rem 0 or 15px', 'mysterythemes-toolkit'),
				value: attributes.margin || '',
				onChange: function (val) { setAttributes({ margin: val }); }
			}),
			createElement(SelectControl, {
				label: __('Alignment', 'mysterythemes-toolkit'),
				value: attributes.alignment || 'left',
				options: [
					{ label: __('Left', 'mysterythemes-toolkit'), value: 'left' },
					{ label: __('Center', 'mysterythemes-toolkit'), value: 'center' },
					{ label: __('Right', 'mysterythemes-toolkit'), value: 'right' }
				],
				onChange: function (val) { setAttributes({ alignment: val }); }
			}),
			createElement(
				'div',
				{ style: { marginTop: '20px', paddingTop: '14px', borderTop: '1px solid #e0e0e0', textAlign: 'center' } },
				createElement(
					Button,
					{
						isSecondary: true,
						isDestructive: true,
						onClick: handleReset,
						style: { width: '100%', justifyContent: 'center' }
					},
					__('Reset to Default', 'mysterythemes-toolkit')
				)
			)
		);
	}

	/**
	 * Reusable Horizontal Tab Panel component for Toolkit blocks.
	 *
	 * @param {Object} props Block props.
	 * @param {Function} renderContentCallback Function returning Content tab elements.
	 * @param {Function} renderDesignCallback Function returning Design tab elements.
	 * @return {Object} React element.
	 */
	function renderToolkitInspectorTabs(props, renderContentCallback, renderDesignCallback) {
		return createElement(TabPanel, {
			className: 'mt-toolkit-inspector-tabs',
			activeClass: 'is-active',
			tabs: [
				{
					name: 'content',
					title: __('Content', 'mysterythemes-toolkit'),
					icon: 'admin-generic'
				},
				{
					name: 'design',
					title: __('Design', 'mysterythemes-toolkit'),
					icon: 'art'
				}
			]
		}, function (tab) {
			if ('content' === tab.name) {
				return renderContentCallback(props);
			}
			return renderDesignCallback(props);
		});
	}

	// 1. Post Meta Block
	registerBlockType('mysterythemes-toolkit/post-meta', {
		icon: iconPostMeta,
		edit: function (props) {
			var attributes = props.attributes;
			var blockProps = useBlockProps({
				style: buildBlockInlineStyles(attributes),
				onClick: handleEditorLinkClick
			});

			function renderContentTab() {
				return createElement(
					PanelBody,
					{ title: __('Content Settings', 'mysterythemes-toolkit'), initialOpen: true },
					createElement(ToggleControl, {
						label: __('Show Author', 'mysterythemes-toolkit'),
						checked: attributes.showAuthor,
						onChange: function (value) { props.setAttributes({ showAuthor: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Date', 'mysterythemes-toolkit'),
						checked: attributes.showDate,
						onChange: function (value) { props.setAttributes({ showDate: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Modified Date', 'mysterythemes-toolkit'),
						checked: attributes.showModifiedDate,
						onChange: function (value) { props.setAttributes({ showModifiedDate: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Categories', 'mysterythemes-toolkit'),
						checked: attributes.showCategories,
						onChange: function (value) { props.setAttributes({ showCategories: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Comments', 'mysterythemes-toolkit'),
						checked: attributes.showComments,
						onChange: function (value) { props.setAttributes({ showComments: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Icons', 'mysterythemes-toolkit'),
						checked: attributes.showIcons,
						onChange: function (value) { props.setAttributes({ showIcons: value }); }
					}),
					createElement(SelectControl, {
						label: __('Separator Style', 'mysterythemes-toolkit'),
						value: attributes.separatorStyle || 'dot',
						options: [
							{ label: __('Dot (·)', 'mysterythemes-toolkit'), value: 'dot' },
							{ label: __('Slash (/)', 'mysterythemes-toolkit'), value: 'slash' },
							{ label: __('Dash (-)', 'mysterythemes-toolkit'), value: 'dash' },
							{ label: __('Pipe (|)', 'mysterythemes-toolkit'), value: 'pipe' }
						],
						onChange: function (val) { props.setAttributes({ separatorStyle: val }); }
					}),
					createElement(TextControl, {
						label: __('Item Order', 'mysterythemes-toolkit'),
						help: __('e.g., author,date,comments', 'mysterythemes-toolkit'),
						value: attributes.itemOrder || 'author,date,comments',
						onChange: function (val) { props.setAttributes({ itemOrder: val }); }
					}),
					createElement(TextControl, {
						label: __('Custom Date Format', 'mysterythemes-toolkit'),
						help: __('Leave empty for site default date format.', 'mysterythemes-toolkit'),
						value: attributes.dateFormat || '',
						onChange: function (value) { props.setAttributes({ dateFormat: value }); }
					})
				);
			}

			function renderDesignTab() {
				var extraDesignControls = createElement(
					Fragment,
					null,
					createElement(RangeControl, {
						label: __('Icon Size (px)', 'mysterythemes-toolkit'),
						value: attributes.iconSize || 14,
						min: 10,
						max: 32,
						step: 1,
						onChange: function (val) { props.setAttributes({ iconSize: val || 14 }); }
					}),
					createElement(RangeControl, {
						label: __('Item Spacing (px)', 'mysterythemes-toolkit'),
						value: attributes.itemSpacing || 8,
						min: 0,
						max: 30,
						step: 1,
						onChange: function (val) { props.setAttributes({ itemSpacing: val }); }
					})
				);

				return renderCommonDesignControls(props, 'post-meta', extraDesignControls);
			}

			return createElement(
				Fragment,
				null,
				createElement(
					InspectorControls,
					null,
					renderToolkitInspectorTabs(props, renderContentTab, renderDesignTab)
				),
				createElement(
					'div',
					blockProps,
					createElement(ServerSideRender, {
						block: 'mysterythemes-toolkit/post-meta',
						attributes: attributes
					})
				)
			);
		},
		save: function () {
			return null;
		}
	});

	// 2. Content Info Block
	registerBlockType('mysterythemes-toolkit/content-info', {
		icon: iconContentInfo,
		edit: function (props) {
			var attributes = props.attributes;
			var blockProps = useBlockProps({
				style: buildBlockInlineStyles(attributes),
				onClick: handleEditorLinkClick
			});

			function renderContentTab() {
				return createElement(
					PanelBody,
					{ title: __('Content Settings', 'mysterythemes-toolkit'), initialOpen: true },
					createElement(ToggleControl, {
						label: __('Show Reading Time', 'mysterythemes-toolkit'),
						checked: attributes.showReadingTime,
						onChange: function (value) { props.setAttributes({ showReadingTime: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Word Count', 'mysterythemes-toolkit'),
						checked: attributes.showWordCount,
						onChange: function (value) { props.setAttributes({ showWordCount: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Date', 'mysterythemes-toolkit'),
						checked: attributes.showDate,
						onChange: function (value) { props.setAttributes({ showDate: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Modified Date', 'mysterythemes-toolkit'),
						checked: attributes.showModifiedDate,
						onChange: function (value) { props.setAttributes({ showModifiedDate: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Author', 'mysterythemes-toolkit'),
						checked: attributes.showAuthor,
						onChange: function (value) { props.setAttributes({ showAuthor: value }); }
					}),
					createElement(RangeControl, {
						label: __('Words Per Minute', 'mysterythemes-toolkit'),
						value: attributes.wordsPerMinute,
						min: 100,
						max: 500,
						step: 10,
						onChange: function (value) { props.setAttributes({ wordsPerMinute: value || 200 }); }
					}),
					createElement(SelectControl, {
						label: __('Layout Style', 'mysterythemes-toolkit'),
						value: attributes.layout,
						options: [
							{ label: __('Inline Row', 'mysterythemes-toolkit'), value: 'inline' },
							{ label: __('Wrap Items', 'mysterythemes-toolkit'), value: 'wrap' },
							{ label: __('Compact Stack', 'mysterythemes-toolkit'), value: 'compact' }
						],
						onChange: function (value) { props.setAttributes({ layout: value }); }
					}),
					createElement(TextControl, {
						label: __('Item Order', 'mysterythemes-toolkit'),
						help: __('e.g., readingTime,wordCount,date,modifiedDate,author', 'mysterythemes-toolkit'),
						value: attributes.itemOrder || 'readingTime,wordCount,date,modifiedDate,author',
						onChange: function (val) { props.setAttributes({ itemOrder: val }); }
					})
				);
			}

			function renderDesignTab() {
				var extraDesignControls = createElement(
					Fragment,
					null,
					createElement(RangeControl, {
						label: __('Item Spacing (px)', 'mysterythemes-toolkit'),
						value: attributes.itemSpacing || 12,
						min: 0,
						max: 30,
						step: 1,
						onChange: function (val) { props.setAttributes({ itemSpacing: val }); }
					}),
					createElement(RangeControl, {
						label: __('Icon Size (px)', 'mysterythemes-toolkit'),
						value: attributes.iconSize || 14,
						min: 10,
						max: 32,
						step: 1,
						onChange: function (val) { props.setAttributes({ iconSize: val || 14 }); }
					})
				);

				return renderCommonDesignControls(props, 'content-info', extraDesignControls);
			}

			return createElement(
				Fragment,
				null,
				createElement(
					InspectorControls,
					null,
					renderToolkitInspectorTabs(props, renderContentTab, renderDesignTab)
				),
				createElement(
					'div',
					blockProps,
					createElement(ServerSideRender, {
						block: 'mysterythemes-toolkit/content-info',
						attributes: attributes
					})
				)
			);
		},
		save: function () {
			return null;
		}
	});

	// 3. Post Navigation Block
	registerBlockType('mysterythemes-toolkit/post-navigation', {
		icon: iconPostNavigation,
		edit: function (props) {
			var attributes = props.attributes;
			var blockProps = useBlockProps({
				style: buildBlockInlineStyles(attributes),
				onClick: handleEditorLinkClick
			});

			function renderContentTab() {
				return createElement(
					PanelBody,
					{ title: __('Content Settings', 'mysterythemes-toolkit'), initialOpen: true },
					createElement(ToggleControl, {
						label: __('Show Post Title', 'mysterythemes-toolkit'),
						checked: attributes.showTitle,
						onChange: function (value) { props.setAttributes({ showTitle: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Featured Image', 'mysterythemes-toolkit'),
						checked: attributes.showImage,
						onChange: function (value) { props.setAttributes({ showImage: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Date', 'mysterythemes-toolkit'),
						checked: attributes.showDate,
						onChange: function (value) { props.setAttributes({ showDate: value }); }
					}),
					createElement(ToggleControl, {
						label: __('Show Category', 'mysterythemes-toolkit'),
						checked: attributes.showCategory,
						onChange: function (value) { props.setAttributes({ showCategory: value }); }
					}),
					createElement(SelectControl, {
						label: __('Layout Option', 'mysterythemes-toolkit'),
						value: attributes.layout,
						options: [
							{ label: __('Side by Side Grid', 'mysterythemes-toolkit'), value: 'grid' },
							{ label: __('Vertical Stack', 'mysterythemes-toolkit'), value: 'stack' }
						],
						onChange: function (value) { props.setAttributes({ layout: value }); }
					})
				);
			}

			function renderDesignTab() {
				var extraDesignControls = createElement(
					Fragment,
					null,
					createElement(RangeControl, {
						label: __('Title Font Size (px)', 'mysterythemes-toolkit'),
						value: attributes.titleFontSize || 16,
						min: 14,
						max: 36,
						step: 1,
						onChange: function (val) { props.setAttributes({ titleFontSize: Math.max(14, val || 16) }); }
					}),
					createElement(
						BaseControl,
						{ label: __('Title Color', 'mysterythemes-toolkit') },
						createElement(ColorPalette, {
							value: attributes.titleColor || '',
							onChange: function (val) { props.setAttributes({ titleColor: val || '' }); }
						})
					),
					createElement(RangeControl, {
						label: __('Thumbnail Size (px)', 'mysterythemes-toolkit'),
						value: attributes.thumbnailSize || 52,
						min: 32,
						max: 120,
						step: 2,
						onChange: function (val) { props.setAttributes({ thumbnailSize: val || 52 }); }
					}),
					createElement(RangeControl, {
						label: __('Gap Between Cards (px)', 'mysterythemes-toolkit'),
						value: attributes.gap || 20,
						min: 0,
						max: 50,
						step: 2,
						onChange: function (val) { props.setAttributes({ gap: val }); }
					}),
					createElement(SelectControl, {
						label: __('Border Style', 'mysterythemes-toolkit'),
						value: attributes.borderStyle || 'solid',
						options: [
							{ label: __('Solid', 'mysterythemes-toolkit'), value: 'solid' },
							{ label: __('Dashed', 'mysterythemes-toolkit'), value: 'dashed' },
							{ label: __('Dotted', 'mysterythemes-toolkit'), value: 'dotted' },
							{ label: __('None', 'mysterythemes-toolkit'), value: 'none' }
						],
						onChange: function (val) { props.setAttributes({ borderStyle: val }); }
					})
				);

				return renderCommonDesignControls(props, 'post-navigation', extraDesignControls);
			}

			return createElement(
				Fragment,
				null,
				createElement(
					InspectorControls,
					null,
					renderToolkitInspectorTabs(props, renderContentTab, renderDesignTab)
				),
				createElement(
					'div',
					blockProps,
					createElement(ServerSideRender, {
						block: 'mysterythemes-toolkit/post-navigation',
						attributes: attributes
					})
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
