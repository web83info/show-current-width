"use strict";

class ShowCurrentWidth {

	constructor() {
		if (typeof ShowCurrentWidthVariables === 'undefined') {
			return;
		}

		this.config = {
			breakpointsDefinition: ShowCurrentWidthVariables.breakpoints_definition || '',
			breakpointsShow: Number(ShowCurrentWidthVariables.breakpoints_show) === 1,
			animationShow: Number(ShowCurrentWidthVariables.animation_show) === 1,
			delay: Number(ShowCurrentWidthVariables.animation_timeout) || 500,
		};

		this.resizeTimer = null;
		this.animationFrameId = null;
		this.widthFrom = 0;
		this.widthTo = window.innerWidth;
		this.widthNow = 0;

		this.breakpoints = this.parseBreakpoints(this.config.breakpointsDefinition);
		this.elements = {};

		this.init();
	}

	init() {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', () => this.setup());
		} else {
			this.setup();
		}
	}

	setup() {
		const root = document.getElementById('wp-admin-bar-show-current-width');
		if (!root) {
			return;
		}

		this.elements = {
			root: root,
			iconWidth: root.querySelector('.ab-icon .width'),
			labelWidth: root.querySelector('.ab-label .width'),
			breakpointShort: root.querySelector('.breakpoint'),
			breakpointLong: document.querySelector('#wp-admin-bar-show-current-width-breakpoint .breakpoint'),
			breakpointItems: this.breakpoints.map((_, index) =>
				document.querySelector(`#wp-admin-bar-show-current-width-breakpoint-${index} .icon`)
			),
		};

		this.showWidth();

		window.addEventListener('resize', () => {
			clearTimeout(this.resizeTimer);
			this.resizeTimer = setTimeout(() => {
				this.showWidth();
			}, this.config.delay);
		}, { passive: true });
	}

	parseBreakpoints(definition) {
		return definition
			.split(/\r?\n/)
			.map(line => line.trim())
			.filter(line => line.length > 0)
			.map(line => line.split(/\s*,\s*/))
			.filter(parts => parts.length >= 4)
			.map(parts => ({
				min: parseFloat(parts[0]) || 0,
				max: parseFloat(parts[1]) || Infinity,
				shortName: parts[2] || '',
				longName: parts[3] || '',
			}));
	}

	showWidth() {
		this.widthTo = window.innerWidth;

		if (this.config.animationShow) {
			this.startAnimation();
		} else {
			this.widthNow = this.widthTo;
			this.render(this.widthTo);
		}
	}

	startAnimation() {
		if (this.animationFrameId) {
			cancelAnimationFrame(this.animationFrameId);
		}

		const step = () => {
			const diff = this.widthTo - this.widthNow;
			const speed = Math.abs(diff) / 10;

			if (Math.abs(diff) <= Math.max(1, speed)) {
				this.widthNow = this.widthTo;
				this.render(this.widthNow);
				this.animationFrameId = null;
				return;
			}

			this.widthNow += diff > 0 ? speed : -speed;
			this.render(this.widthNow);
			this.animationFrameId = requestAnimationFrame(step);
		};

		this.animationFrameId = requestAnimationFrame(step);
	}

	render(width) {
		const roundedWidth = Math.round(width);

		if (this.elements.iconWidth) {
			this.elements.iconWidth.textContent = roundedWidth;
		}
		if (this.elements.labelWidth) {
			this.elements.labelWidth.textContent = roundedWidth;
		}

		if (!this.config.breakpointsShow) {
			return;
		}

		let activeShort = '';
		let activeLong = '';
		let activeIndex = -1;

		for (let i = 0; i < this.breakpoints.length; i++) {
			const bp = this.breakpoints[i];
			if (bp.min <= width && width < bp.max) {
				activeShort = bp.shortName;
				activeLong = bp.longName;
				activeIndex = i;
				break;
			}
		}

		if (this.elements.breakpointShort) {
			this.elements.breakpointShort.textContent = activeShort;
		}
		if (this.elements.breakpointLong) {
			this.elements.breakpointLong.textContent = activeLong;
		}

		this.elements.breakpointItems.forEach((el, index) => {
			if (el) {
				el.textContent = (index === activeIndex) ? '»' : '';
			}
		});
	}

}

new ShowCurrentWidth();
