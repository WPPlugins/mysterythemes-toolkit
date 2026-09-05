jQuery(document).ready(function ($) {
	'use strict';

	/**
	 * Initialize jQuery UI Tabs on block-based tabbed instances
	 */
	$('.np-block.news_portal_default_tabbed .np-default-tabbed-wrapper, [id^="np-tabbed-block-"]').each(function () {
		var $tab = $(this);
		if (typeof $.fn.tabs === 'function' && !$tab.hasClass('ui-tabs')) {
			$tab.tabs();
		}
	});

	/**
	 * Initialize LightSlider on block-based slider instances
	 */
	$('.np-block.news_portal_featured_slider').each(function () {
		var $slider = $(this).find('.np-main-slider');
		if ($slider.length && typeof $.fn.lightSlider === 'function') {
			if (!$slider.hasClass('lightSlider')) {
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
		}
	});

	/**
	 * Initialize LightSlider on block-based carousel instances
	 */
	$('.np-block.news_portal_carousel').each(function () {
		var $wrapper = $(this);
		var $carousel = $wrapper.find('#blockCarousel');

		if ($carousel.length && typeof $.fn.lightSlider === 'function') {
			if (!$carousel.hasClass('lightSlider')) {
				var sliderInstance = $carousel.lightSlider({
					auto: true,
					loop: true,
					pauseOnHover: true,
					pager: false,
					speed: 1500,
					pause: 6000,
					controls: false,
					prevHtml: '<i class="fa fa-angle-left"></i>',
					nextHtml: '<i class="fa fa-angle-right"></i>',
					item: 4,
					onSliderLoad: function () {
						$carousel.removeClass('cS-hidden');
					},
					responsive: [
						{
							breakpoint: 840,
							settings: {
								item: 2,
								slideMove: 1,
								slideMargin: 6
							}
						},
						{
							breakpoint: 480,
							settings: {
								item: 1,
								slideMove: 1
							}
						}
					]
				});

				$wrapper.find('.np-navPrev').off('click').on('click', function () {
					sliderInstance.goToPrevSlide();
				});
				$wrapper.find('.np-navNext').off('click').on('click', function () {
					sliderInstance.goToNextSlide();
				});
			}
		}
	});
});
