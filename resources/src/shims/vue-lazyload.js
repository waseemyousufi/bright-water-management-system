function resolveSrc(value) {
  if (!value) {
    return '';
  }
  if (typeof value === 'object') {
    return value.src || value.loading || value.error || '';
  }
  return value;
}

function applyLazy(el, binding) {
  if (!el) {
    return;
  }
  const src = resolveSrc(binding && binding.value);
  if (!src) {
    return;
  }

  if (binding && binding.arg === 'background-image') {
    el.style.backgroundImage = 'url(\"' + src + '\")';
    return;
  }

  if (el.tagName && el.tagName.toLowerCase() === 'img') {
    el.setAttribute('src', src);
  } else {
    el.style.backgroundImage = 'url(\"' + src + '\")';
  }
}

const VueLazyloadShim = {
  install(Vue) {
    if (!Vue || typeof Vue.directive !== 'function') {
      return;
    }

    Vue.directive('lazy', {
      mounted(el, binding) {
        applyLazy(el, binding);
      },
      updated(el, binding) {
        applyLazy(el, binding);
      },
    });

    Vue.directive('lazy-container', {
      mounted() {},
      updated() {},
      unmounted() {},
    });

    Vue.component('lazy-component', {
      render(h) {
        return h('div', this.$slots.default);
      },
    });

    Vue.component('lazy-image', {
      props: {
        src: [String, Object],
        tag: { type: String, default: 'img' },
      },
      render(h) {
        const src = resolveSrc(this.src);
        const data = this.tag === 'img' ? { attrs: { src } } : {};
        return h(this.tag, data, this.$slots.default);
      },
    });
  },
};

export default VueLazyloadShim;
