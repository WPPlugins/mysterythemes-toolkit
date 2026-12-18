(function () {
	'use strict';

	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls || wp.editor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps || function () { return {}; };
	var MediaUpload = wp.blockEditor.MediaUpload || wp.editor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck || wp.editor.MediaUploadCheck;
	var ServerSideRender = wp.serverSideRender || wp.components.ServerSideRender;
	var useEffect = wp.element.useEffect;
	var useState = wp.element.useState;
	var useRef = wp.element.useRef;
	var __ = wp.i18n.__;

	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var CheckboxControl = wp.components.CheckboxControl || wp.components.ToggleControl;
	var RangeControl = wp.components.RangeControl;
	var Button = wp.components.Button;

	// Toolkit brand blue color for block inserter icons.
	var brandIconColor = '#3a83f7';

	/**
	 * Helper hook to get categories list from localized script or REST API.
	 */
	function useCategoriesList() {
		var initial = window.newsPortalBlockCategories || [
			{ value: 0, label: __('All Categories / Select Category', 'mysterythemes-toolkit') }
		];
		var state = useState(initial);
		var categories = state[0];
		var setCategories = state[1];

		useEffect(function () {
			if (window.newsPortalBlockCategories && window.newsPortalBlockCategories.length > 1) {
				return;
			}
			if (wp.apiFetch) {
				wp.apiFetch({ path: '/wp/v2/categories?per_page=100' }).then(function (cats) {
					var list = [
						{ value: 0, label: __('All Categories / Select Category', 'mysterythemes-toolkit') }
					];
					cats.forEach(function (c) {
						list.push({ value: c.id, label: c.name + ' (' + c.count + ')' });
					});
					setCategories(list);
				}).catch(function () {});
			}
		}, []);

		return categories;
	}

	// 1. Ads Banner Block
	registerBlockType('news-portal/ads-banner', {
		icon: {
			foreground: brandIconColor,
			src: 'format-image'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var bannerTitle = attributes.bannerTitle || '';
			var bannerImage = attributes.bannerImage || '';
			var bannerUrl = attributes.bannerUrl || '';
			var bannerTarget = attributes.bannerTarget || false;
			var bannerRel = attributes.bannerRel || false;

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Banner Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Banner title', 'mysterythemes-toolkit'),
						value: bannerTitle,
						onChange: function (val) { setAttributes({ bannerTitle: val }); }
					}),
					el(
						'div',
						{ className: 'components-base-control', style: { marginBottom: '16px' } },
						el(
							'label',
							{ className: 'components-base-control__label', style: { display: 'block', marginBottom: '8px' } },
							__('Select banner image', 'mysterythemes-toolkit')
						),
						el(
							MediaUploadCheck,
							{},
							el(MediaUpload, {
								onSelect: function (media) { setAttributes({ bannerImage: media.url }); },
								allowedTypes: ['image'],
								value: bannerImage,
								render: function (obj) {
									return el(
										'div',
										{},
										bannerImage
											? el(
												'div',
												{},
												el('img', {
													src: bannerImage,
													alt: bannerTitle || 'Banner',
													style: { maxWidth: '100%', height: 'auto', marginBottom: '8px', display: 'block', borderRadius: '4px' }
												}),
												el(Button, { isSecondary: true, onClick: obj.open }, __('Replace Image', 'mysterythemes-toolkit')),
												el(
													Button,
													{
														isDestructive: true,
														isTertiary: true,
														onClick: function () { setAttributes({ bannerImage: '' }); },
														style: { marginLeft: '8px' }
													},
													__('Remove Image', 'mysterythemes-toolkit')
												)
											)
											: el(Button, { isPrimary: true, onClick: obj.open }, __('Select Image', 'mysterythemes-toolkit'))
									);
								}
							})
						)
					),
					el(TextControl, {
						label: __('Banner Link', 'mysterythemes-toolkit'),
						type: 'url',
						value: bannerUrl,
						onChange: function (val) { setAttributes({ bannerUrl: val }); }
					}),
					el(ToggleControl, {
						label: __('Open in new tab', 'mysterythemes-toolkit'),
						checked: !!bannerTarget,
						onChange: function (val) { setAttributes({ bannerTarget: val }); }
					}),
					el(ToggleControl, {
						label: __('Rel attribute for link (nofollow)', 'mysterythemes-toolkit'),
						checked: !!bannerRel,
						onChange: function (val) { setAttributes({ bannerRel: val }); }
					})
				)
			);

			var preview = bannerImage
				? el(ServerSideRender, { block: 'news-portal/ads-banner', attributes: attributes })
				: el(
					'div',
					{ style: { padding: '24px', border: '2px dashed #ccc', textAlign: 'center', background: '#f9f9f9', borderRadius: '4px' } },
					el('strong', {}, __('NP: Ads Banner', 'mysterythemes-toolkit')),
					el('p', { style: { margin: '8px 0 0' } }, __('Please select a banner image in the block settings on the right.', 'mysterythemes-toolkit'))
				);

			return el('div', blockProps, inspectorControls, preview);
		},
		save: function () {
			return null;
		}
	});

	// 2. Block Posts Block
	registerBlockType('news-portal/block-posts', {
		icon: {
			foreground: brandIconColor,
			src: 'grid-view'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var blockTitle = attributes.blockTitle || '';
			var categoryId = attributes.categoryId || 0;
			var layout = attributes.layout || 'layout1';

			var catOptions = useCategoriesList();

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Block Posts Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Block title', 'mysterythemes-toolkit'),
						value: blockTitle,
						onChange: function (val) { setAttributes({ blockTitle: val }); }
					}),
					el(SelectControl, {
						label: __('Block Category', 'mysterythemes-toolkit'),
						value: String(categoryId),
						options: catOptions.map(function (opt) {
							return { value: String(opt.value), label: opt.label };
						}),
						onChange: function (val) { setAttributes({ categoryId: parseInt(val, 10) || 0 }); }
					}),
					el(SelectControl, {
						label: __('Block Layouts', 'mysterythemes-toolkit'),
						value: layout,
						options: [
							{ label: __('Layout 1 (Default)', 'mysterythemes-toolkit'), value: 'layout1' },
							{ label: __('Layout 2 (Two Big Posts)', 'mysterythemes-toolkit'), value: 'layout2' },
							{ label: __('Layout 3 (Grid Box)', 'mysterythemes-toolkit'), value: 'layout3' },
							{ label: __('Layout 4 (Alternate Grid)', 'mysterythemes-toolkit'), value: 'layout4' }
						],
						onChange: function (val) { setAttributes({ layout: val }); }
					})
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(ServerSideRender, { block: 'news-portal/block-posts', attributes: attributes })
			);
		},
		save: function () {
			return null;
		}
	});

	// 3. Carousel Block
	registerBlockType('news-portal/carousel', {
		icon: {
			foreground: brandIconColor,
			src: 'images-alt2'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var wrapperRef = useRef(null);

			var blockTitle = attributes.blockTitle || '';
			var categoryIds = attributes.categoryIds || [];

			var catOptions = useCategoriesList();

			useEffect(function () {
				var container = wrapperRef.current;
				if (!container) {
					return;
				}

				var ownerDoc = container.ownerDocument;
				var ownerWin = ownerDoc.defaultView || window;
				var $ = ownerWin.jQuery || window.jQuery;

				if (!$) {
					return;
				}

				var initEditorSlider = function () {
					var $container = $(container);
					var $slider = $container.find('#blockCarousel');

					if ($slider.length && typeof $.fn.lightSlider === 'function') {
						if ($slider.hasClass('lightSlider') || $slider.parent().hasClass('lSSlideWrapper')) {
							return;
						}

						var sliderInstance = $slider.lightSlider({
							auto: true,
							loop: true,
							pauseOnHover: true,
							pager: false,
							enableTouch: false,
							enableDrag: false,
							speed: 1500,
							pause: 6000,
							controls: false,
							prevHtml: '<i class="fa fa-angle-left"></i>',
							nextHtml: '<i class="fa fa-angle-right"></i>',
							item: 4,
							onSliderLoad: function () {
								$slider.removeClass('cS-hidden');
							},
							responsive: [
								{ breakpoint: 840, settings: { item: 2, slideMove: 1, slideMargin: 6 } },
								{ breakpoint: 480, settings: { item: 1, slideMove: 1 } }
							]
						});

						$container.find('.np-navPrev').off('click').on('click', function () {
							sliderInstance.goToPrevSlide();
						});
						$container.find('.np-navNext').off('click').on('click', function () {
							sliderInstance.goToNextSlide();
						});
					}
				};

				var observer = new MutationObserver(function () {
					initEditorSlider();
				});

				observer.observe(container, { childList: true, subtree: true });
				initEditorSlider();

				return function () {
					observer.disconnect();
				};
			}, [attributes]);

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Carousel Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Block title', 'mysterythemes-toolkit'),
						value: blockTitle,
						onChange: function (val) { setAttributes({ blockTitle: val }); }
					}),
					el(SelectControl, {
						multiple: true,
						label: __('Block Categories (Hold Ctrl/Cmd to select multiple)', 'mysterythemes-toolkit'),
						value: (categoryIds || []).map(function (id) { return String(id); }),
						options: catOptions.map(function (opt) {
							return { value: String(opt.value), label: opt.label };
						}),
						onChange: function (val) {
							var selected = [];
							if (Array.isArray(val)) {
								selected = val.map(function (v) { return parseInt(v, 10); }).filter(function (v) { return !isNaN(v) && v > 0; });
							} else if (val) {
								var p = parseInt(val, 10);
								if (!isNaN(p) && p > 0) {
									selected = [p];
								}
							}
							setAttributes({ categoryIds: selected });
						}
					})
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(
					'div',
					{ ref: wrapperRef, className: 'np-block-render-wrapper' },
					el(ServerSideRender, { block: 'news-portal/carousel', attributes: attributes })
				)
			);
		},
		save: function () {
			return null;
		}
	});

	// 4. Featured Posts Block
	registerBlockType('news-portal/featured-posts', {
		icon: {
			foreground: brandIconColor,
			src: 'layout'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var blockTitle = attributes.blockTitle || '';
			var categoryIds = attributes.categoryIds || [];

			var catOptions = useCategoriesList();

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Featured Posts Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Block title', 'mysterythemes-toolkit'),
						value: blockTitle,
						onChange: function (val) { setAttributes({ blockTitle: val }); }
					}),
					el(SelectControl, {
						multiple: true,
						label: __('Block Categories (Hold Ctrl/Cmd to select multiple)', 'mysterythemes-toolkit'),
						value: (categoryIds || []).map(function (id) { return String(id); }),
						options: catOptions.map(function (opt) {
							return { value: String(opt.value), label: opt.label };
						}),
						onChange: function (val) {
							var selected = [];
							if (Array.isArray(val)) {
								selected = val.map(function (v) { return parseInt(v, 10); }).filter(function (v) { return !isNaN(v) && v > 0; });
							} else if (val) {
								var p = parseInt(val, 10);
								if (!isNaN(p) && p > 0) {
									selected = [p];
								}
							}
							setAttributes({ categoryIds: selected });
						}
					})
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(ServerSideRender, { block: 'news-portal/featured-posts', attributes: attributes })
			);
		},
		save: function () {
			return null;
		}
	});

	// 5. Featured Slider Block
	registerBlockType('news-portal/featured-slider', {
		icon: {
			foreground: brandIconColor,
			src: 'slides'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var wrapperRef = useRef(null);

			var sliderCategoryIds = attributes.sliderCategoryIds || [];
			var featuredCategoryIds = attributes.featuredCategoryIds || [];

			var catOptions = useCategoriesList();

			useEffect(function () {
				var container = wrapperRef.current;
				if (!container) {
					return;
				}

				var ownerDoc = container.ownerDocument;
				var ownerWin = ownerDoc.defaultView || window;
				var $ = ownerWin.jQuery || window.jQuery;

				if (!$) {
					return;
				}

				var initEditorSlider = function () {
					var $container = $(container);
					var $slider = $container.find('.np-main-slider');

					if ($slider.length && typeof $.fn.lightSlider === 'function') {
						if ($slider.hasClass('lightSlider') || $slider.parent().hasClass('lSSlideWrapper')) {
							return;
						}

						$slider.lightSlider({
							item: 1,
							auto: true,
							pager: false,
							loop: true,
							slideMargin: 0,
							speed: 1500,
							pause: 6000,
							enableTouch: false,
							enableDrag: false,
							prevHtml: '<i class="fa fa-angle-left"></i>',
							nextHtml: '<i class="fa fa-angle-right"></i>',
							onSliderLoad: function () {
								$slider.removeClass('cS-hidden');
							}
						});
					}
				};

				var observer = new MutationObserver(function () {
					initEditorSlider();
				});

				observer.observe(container, { childList: true, subtree: true });
				initEditorSlider();

				return function () {
					observer.disconnect();
				};
			}, [attributes]);

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Featured Slider Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(SelectControl, {
						multiple: true,
						label: __('Slider Categories (Hold Ctrl/Cmd to select multiple)', 'mysterythemes-toolkit'),
						value: (sliderCategoryIds || []).map(function (id) { return String(id); }),
						options: catOptions.map(function (opt) {
							return { value: String(opt.value), label: opt.label };
						}),
						onChange: function (val) {
							var selected = [];
							if (Array.isArray(val)) {
								selected = val.map(function (v) { return parseInt(v, 10); }).filter(function (v) { return !isNaN(v) && v > 0; });
							} else if (val) {
								var p = parseInt(val, 10);
								if (!isNaN(p) && p > 0) {
									selected = [p];
								}
							}
							setAttributes({ sliderCategoryIds: selected });
						}
					}),
					el(SelectControl, {
						multiple: true,
						label: __('Featured Post Categories (Hold Ctrl/Cmd to select multiple)', 'mysterythemes-toolkit'),
						value: (featuredCategoryIds || []).map(function (id) { return String(id); }),
						options: catOptions.map(function (opt) {
							return { value: String(opt.value), label: opt.label };
						}),
						onChange: function (val) {
							var selected = [];
							if (Array.isArray(val)) {
								selected = val.map(function (v) { return parseInt(v, 10); }).filter(function (v) { return !isNaN(v) && v > 0; });
							} else if (val) {
								var p = parseInt(val, 10);
								if (!isNaN(p) && p > 0) {
									selected = [p];
								}
							}
							setAttributes({ featuredCategoryIds: selected });
						}
					})
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(
					'div',
					{ ref: wrapperRef, className: 'np-block-render-wrapper' },
					el(ServerSideRender, { block: 'news-portal/featured-slider', attributes: attributes })
				)
			);
		},
		save: function () {
			return null;
		}
	});

	// 6. Recent Posts Block
	registerBlockType('news-portal/recent-posts', {
		icon: {
			foreground: brandIconColor,
			src: 'list-view'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var widgetTitle = attributes.widgetTitle || '';
			var postsCount = attributes.postsCount || 5;

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Recent Posts Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Widget title', 'mysterythemes-toolkit'),
						value: widgetTitle,
						onChange: function (val) { setAttributes({ widgetTitle: val }); }
					}),
					el(RangeControl, {
						label: __('No. of Posts', 'mysterythemes-toolkit'),
						value: postsCount,
						onChange: function (val) { setAttributes({ postsCount: parseInt(val, 10) || 5 }); },
						min: 1,
						max: 20
					})
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(ServerSideRender, { block: 'news-portal/recent-posts', attributes: attributes })
			);
		},
		save: function () {
			return null;
		}
	});

	// 7. Social Media Block
	registerBlockType('news-portal/social-media', {
		icon: {
			foreground: brandIconColor,
			src: 'share'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var widgetTitle = attributes.widgetTitle || '';

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Social Media Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Widget title', 'mysterythemes-toolkit'),
						value: widgetTitle,
						onChange: function (val) { setAttributes({ widgetTitle: val }); }
					}),
					el(
						'p',
						{ style: { fontSize: '12px', color: '#666', fontStyle: 'italic', marginTop: '8px' } },
						__('Social profile links are configured in Customizer -> Header Settings / Social Icons.', 'mysterythemes-toolkit')
					)
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(ServerSideRender, { block: 'news-portal/social-media', attributes: attributes })
			);
		},
		save: function () {
			return null;
		}
	});

	// 8. Default Tabbed Block
	registerBlockType('news-portal/tabbed-posts', {
		icon: {
			foreground: brandIconColor,
			src: 'index-card'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();
			var wrapperRef = useRef(null);

			var latestTabTitle = attributes.latestTabTitle || __('Latest', 'mysterythemes-toolkit');
			var commentsTabTitle = attributes.commentsTabTitle || __('Comments', 'mysterythemes-toolkit');

			useEffect(function () {
				var container = wrapperRef.current;
				if (!container) {
					return;
				}

				var ownerDoc = container.ownerDocument;
				var ownerWin = ownerDoc.defaultView || window;
				var $ = ownerWin.jQuery || window.jQuery;

				if (!$) {
					return;
				}

				var initTabs = function () {
					var $tabWrapper = $(container).find('.np-default-tabbed-wrapper');
					if ($tabWrapper.length && typeof $.fn.tabs === 'function') {
						if ($tabWrapper.hasClass('ui-tabs')) {
							return;
						}
						$tabWrapper.tabs();
					}
				};

				var observer = new MutationObserver(function () {
					initTabs();
				});

				observer.observe(container, { childList: true, subtree: true });
				initTabs();

				return function () {
					observer.disconnect();
				};
			}, [attributes]);

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Tabbed Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Latest Tab title', 'mysterythemes-toolkit'),
						value: latestTabTitle,
						onChange: function (val) { setAttributes({ latestTabTitle: val }); }
					}),
					el(TextControl, {
						label: __('Comments Tab title', 'mysterythemes-toolkit'),
						value: commentsTabTitle,
						onChange: function (val) { setAttributes({ commentsTabTitle: val }); }
					})
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(
					'div',
					{ ref: wrapperRef, className: 'np-block-render-wrapper' },
					el(ServerSideRender, { block: 'news-portal/tabbed-posts', attributes: attributes })
				)
			);
		},
		save: function () {
			return null;
		}
	});

	// 9. Timeline Block
	registerBlockType('news-portal/timeline', {
		icon: {
			foreground: brandIconColor,
			src: 'clock'
		},
		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps();

			var timelineTitle = attributes.timelineTitle || '';
			var postSource = attributes.postSource || 'recent';
			var layout = attributes.layout || 'layout1';
			var postsCount = (typeof attributes.postsCount === 'number' && attributes.postsCount >= 1)
				? attributes.postsCount
				: 5;
			var showThumbnail = (typeof attributes.showThumbnail === 'boolean')
				? attributes.showThumbnail
				: true;

			var inspectorControls = el(
				InspectorControls,
				{},
				el(
					PanelBody,
					{ title: __('Timeline Settings', 'mysterythemes-toolkit'), initialOpen: true },
					el(TextControl, {
						label: __('Timeline Title', 'mysterythemes-toolkit'),
						help: __('Enter your timeline title. Leave blank to hide the title.', 'mysterythemes-toolkit'),
						value: timelineTitle,
						onChange: function (val) { setAttributes({ timelineTitle: val }); }
					}),
					el(SelectControl, {
						label: __('Post Source', 'mysterythemes-toolkit'),
						value: postSource,
						options: [
							{ label: __('Recent Posts', 'mysterythemes-toolkit'), value: 'recent' },
							{ label: __('Random Posts', 'mysterythemes-toolkit'), value: 'random' },
							{ label: __('Latest Commented Posts', 'mysterythemes-toolkit'), value: 'latest_commented' }
						],
						onChange: function (val) { setAttributes({ postSource: val }); }
					}),
					el(SelectControl, {
						label: __('Timeline Layout', 'mysterythemes-toolkit'),
						value: layout,
						options: [
							{ label: __('Layout 1 (Classic Vertical Timeline)', 'mysterythemes-toolkit'), value: 'layout1' },
							{ label: __('Layout 2 (Editorial Numbered List)', 'mysterythemes-toolkit'), value: 'layout2' },
							{ label: __('Layout 3 (Card Timeline)', 'mysterythemes-toolkit'), value: 'layout3' }
						],
						onChange: function (val) { setAttributes({ layout: val }); }
					}),
					el(RangeControl, {
						label: __('Number of Posts', 'mysterythemes-toolkit'),
						value: postsCount,
						onChange: function (val) {
							var parsed = parseInt(val, 10);
							setAttributes({ postsCount: (!isNaN(parsed) && parsed >= 1) ? parsed : 5 });
						},
						min: 1,
						max: 20
					}),
					el(CheckboxControl, {
						label: __('Show Thumbnail', 'mysterythemes-toolkit'),
						checked: showThumbnail,
						onChange: function (val) { setAttributes({ showThumbnail: !!val }); }
					})
				)
			);

			return el(
				'div',
				blockProps,
				inspectorControls,
				el(ServerSideRender, { block: 'news-portal/timeline', attributes: attributes })
			);
		},
		save: function () {
			return null;
		}
	});
})();
