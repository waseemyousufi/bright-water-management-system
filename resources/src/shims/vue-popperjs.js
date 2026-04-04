import Popper from 'popper.js';

function on(element, event, handler) {
  if (element && event && handler) {
    if (document.addEventListener) {
      element.addEventListener(event, handler, false);
    } else {
      element.attachEvent('on' + event, handler);
    }
  }
}

function off(element, event, handler) {
  if (element && event) {
    if (document.removeEventListener) {
      element.removeEventListener(event, handler, false);
    } else {
      element.detachEvent('on' + event, handler);
    }
  }
}

const SafeVuePopper = {
  props: {
    trigger: {
      type: String,
      default: 'hover',
      validator: value => ['click', 'hover'].indexOf(value) > -1,
    },
    delayOnMouseOver: { type: Number, default: 10 },
    delayOnMouseOut: { type: Number, default: 10 },
    disabled: { type: Boolean, default: false },
    content: String,
    enterActiveClass: String,
    leaveActiveClass: String,
    boundariesSelector: String,
    reference: {},
    forceShow: { type: Boolean, default: false },
    dataValue: { default: null },
    appendToBody: { type: Boolean, default: false },
    visibleArrow: { type: Boolean, default: true },
    transition: { type: String, default: '' },
    options: {
      type: Object,
      default() {
        return {};
      },
    },
  },

  data() {
    return {
      referenceElm: null,
      popperJS: null,
      showPopper: false,
      currentPlacement: '',
      popperOptions: {
        placement: 'bottom',
        computeStyle: { gpuAcceleration: false },
      },
    };
  },

  watch: {
    showPopper(value) {
      if (value) {
        this.$emit('show', this);
        if (this.popperJS) {
          this.popperJS.enableEventListeners();
        }
        this.updatePopper();
      } else {
        if (this.popperJS) {
          this.popperJS.disableEventListeners();
        }
        this.$emit('hide', this);
      }
    },
    forceShow: {
      handler(value) {
        this[value ? 'doShow' : 'doClose']();
      },
      immediate: true,
    },
    disabled(value) {
      if (value) {
        this.showPopper = false;
      }
    },
  },

  created() {
    this.appendedArrow = false;
    this.appendedToBody = false;
    this.popperOptions = Object.assign(this.popperOptions, this.options);
  },

  mounted() {
    const referenceSlot = this.$slots.reference;
    const defaultSlot = this.$slots.default;

    const referenceVNode = Array.isArray(referenceSlot)
      ? referenceSlot[0]
      : typeof referenceSlot === 'function'
        ? (referenceSlot()[0] || null)
        : null;

    const defaultVNode = Array.isArray(defaultSlot)
      ? defaultSlot[0]
      : typeof defaultSlot === 'function'
        ? (defaultSlot()[0] || null)
        : null;

    this.referenceElm = this.reference || (referenceVNode && (referenceVNode.elm || referenceVNode.el));
    this.popper = this.$refs.popper || (defaultVNode && (defaultVNode.elm || defaultVNode.el));

    if (!this.referenceElm || !this.popper) {
      return;
    }

    switch (this.trigger) {
      case 'click':
        on(this.referenceElm, 'click', this.doToggle);
        on(document, 'click', this.handleDocumentClick);
        break;
      case 'hover':
        on(this.referenceElm, 'mouseover', this.onMouseOver);
        on(this.referenceElm, 'focus', this.onMouseOver);
        on(this.popper, 'mouseover', this.onMouseOver);
        on(this.popper, 'focus', this.onMouseOver);
        on(this.referenceElm, 'mouseout', this.onMouseOut);
        on(this.referenceElm, 'blur', this.onMouseOut);
        on(this.popper, 'mouseout', this.onMouseOut);
        on(this.popper, 'blur', this.onMouseOut);
        break;
    }
  },

  methods: {
    doToggle() {
      if (!this.forceShow) {
        this.showPopper = !this.showPopper;
      }
    },
    doShow() {
      this.showPopper = true;
    },
    doClose() {
      this.showPopper = false;
    },
    doDestroy() {
      if (this.showPopper) {
        return;
      }
      if (this.popperJS) {
        this.popperJS.destroy();
        this.popperJS = null;
      }
      if (this.appendedToBody && this.popper && this.popper.parentElement) {
        this.appendedToBody = false;
        document.body.removeChild(this.popper.parentElement);
      }
    },
    createPopper() {
      this.$nextTick(() => {
        if (!this.referenceElm || !this.popper) {
          return;
        }

        if (this.visibleArrow) {
          this.appendArrow(this.popper);
        }

        if (this.appendToBody && !this.appendedToBody) {
          this.appendedToBody = true;
          document.body.appendChild(this.popper.parentElement);
        }

        if (this.popperJS && this.popperJS.destroy) {
          this.popperJS.destroy();
        }

        if (this.boundariesSelector) {
          const boundariesElement = document.querySelector(this.boundariesSelector);
          if (boundariesElement) {
            this.popperOptions.modifiers = Object.assign({}, this.popperOptions.modifiers);
            this.popperOptions.modifiers.preventOverflow = Object.assign({}, this.popperOptions.modifiers.preventOverflow);
            this.popperOptions.modifiers.preventOverflow.boundariesElement = boundariesElement;
          }
        }

        this.popperOptions.onCreate = () => {
          this.$emit('created', this);
          this.$nextTick(this.updatePopper);
        };

        this.popperJS = new Popper(this.referenceElm, this.popper, this.popperOptions);
      });
    },
    destroyPopper() {
      off(this.referenceElm, 'click', this.doToggle);
      off(this.referenceElm, 'mouseup', this.doClose);
      off(this.referenceElm, 'mousedown', this.doShow);
      off(this.referenceElm, 'focus', this.doShow);
      off(this.referenceElm, 'blur', this.doClose);
      off(this.referenceElm, 'mouseout', this.onMouseOut);
      off(this.referenceElm, 'mouseover', this.onMouseOver);
      off(document, 'click', this.handleDocumentClick);

      this.showPopper = false;
      this.doDestroy();
    },
    appendArrow(element) {
      if (this.appendedArrow || !element) {
        return;
      }

      this.appendedArrow = true;
      const arrow = document.createElement('div');
      arrow.setAttribute('x-arrow', '');
      arrow.className = 'popper__arrow';
      element.appendChild(arrow);
    },
    updatePopper() {
      this.popperJS ? this.popperJS.scheduleUpdate() : this.createPopper();
    },
    onMouseOver() {
      clearTimeout(this._timer);
      this._timer = setTimeout(() => {
        this.showPopper = true;
      }, this.delayOnMouseOver);
    },
    onMouseOut() {
      clearTimeout(this._timer);
      this._timer = setTimeout(() => {
        this.showPopper = false;
      }, this.delayOnMouseOut);
    },
    handleDocumentClick(e) {
      if (
        !this.$el ||
        !this.referenceElm ||
        this.elementContains(this.$el, e.target) ||
        this.elementContains(this.referenceElm, e.target) ||
        !this.popper ||
        this.elementContains(this.popper, e.target)
      ) {
        return;
      }

      this.$emit('documentClick', this);

      if (this.forceShow) {
        return;
      }

      this.showPopper = false;
    },
    elementContains(elm, otherElm) {
      if (elm && typeof elm.contains === 'function') {
        return elm.contains(otherElm);
      }
      return false;
    },
  },

  destroyed() {
    this.destroyPopper();
  },

  // Keep old render behavior from original vue-popperjs component.
  render(h) {
    return h('span', [
      h(
        'transition',
        {
          props: {
            name: this.transition,
            enterActiveClass: this.enterActiveClass,
            leaveActiveClass: this.leaveActiveClass,
          },
          on: { 'after-leave': this.doDestroy },
        },
        [
          h(
            'span',
            {
              ref: 'popper',
              directives: [
                {
                  name: 'show',
                  value: !this.disabled && this.showPopper,
                },
              ],
            },
            this.$slots.default || [this.content]
          ),
        ]
      ),
      this.$slots.reference,
    ]);
  },
};

export default SafeVuePopper;