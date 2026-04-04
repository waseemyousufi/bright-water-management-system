import Vue, { configureCompat } from "vue";

// Enable Vue 2 render/private APIs required by vue-router v3 and legacy plugins.
configureCompat({
  MODE: 2,
  RENDER_FUNCTION: "suppress-warning",
  PRIVATE_APIS: "suppress-warning",
  COMPONENT_FUNCTIONAL: "suppress-warning",
  INSTANCE_LISTENERS: "suppress-warning",
  OPTIONS_BEFORE_DESTROY: "suppress-warning",
  OPTIONS_DESTROYED: "suppress-warning",
  WATCH_ARRAY: "suppress-warning",
  INSTANCE_EVENT_HOOKS: "suppress-warning",
  INSTANCE_DESTROY: "suppress-warning",
  OPTIONS_DATA_MERGE: "suppress-warning",
  ATTR_FALSE_VALUE: "suppress-warning",
  INSTANCE_SCOPED_SLOTS: "suppress-warning",
  COMPONENT_V_MODEL: "suppress-warning",
  INSTANCE_EVENT_EMITTER: "suppress-warning",
  INSTANCE_SET: "suppress-warning",
  INSTANCE_DELETE: "suppress-warning",
  GLOBAL_DELETE: "suppress-warning",
  GLOBAL_MOUNT: "suppress-warning",
  OPTIONS_DATA_FN: "suppress-warning",
  GLOBAL_PROTOTYPE: "suppress-warning",
  CONFIG_OPTION_MERGE_STRATS: "suppress-warning",
  GLOBAL_SET: "suppress-warning",
  GLOBAL_EXTEND: "suppress-warning",
  GLOBAL_PRIVATE_UTIL: "suppress-warning",
  INSTANCE_CHILDREN: "suppress-warning",
  COMPONENT_ASYNC: "suppress-warning",
  CUSTOM_DIR: "suppress-warning",
  INSTANCE_ATTRS_CLASS_STYLE: "suppress-warning"
});

// Fallback for legacy render functions that access $createElement.
if (!Vue.prototype.$createElement && Vue.h) {
  Vue.prototype.$createElement = Vue.h;
}
if (Vue.config && Vue.config.globalProperties && !Vue.config.globalProperties.$createElement && Vue.h) {
  Vue.config.globalProperties.$createElement = Vue.h;
}

// Legacy vee-validate v3 expects these instance properties to exist.
if (Vue.prototype.$veeOnInput === undefined) {
  Vue.prototype.$veeOnInput = null;
}
if (Vue.prototype.$veeOnBlur === undefined) {
  Vue.prototype.$veeOnBlur = null;
}
if (Vue.prototype.$veeHandler === undefined) {
  Vue.prototype.$veeHandler = null;
}
if (Vue.prototype._ignoreImmediate === undefined) {
  Vue.prototype._ignoreImmediate = false;
}
if (Vue.prototype._resolvedRules === undefined) {
  Vue.prototype._resolvedRules = null;
}
if (Vue.prototype._inputEventName === undefined) {
  Vue.prototype._inputEventName = "input";
}
if (Vue.config && Vue.config.globalProperties) {
  if (Vue.config.globalProperties.$veeOnInput === undefined) {
    Vue.config.globalProperties.$veeOnInput = null;
  }
  if (Vue.config.globalProperties.$veeOnBlur === undefined) {
    Vue.config.globalProperties.$veeOnBlur = null;
  }
  if (Vue.config.globalProperties.$veeHandler === undefined) {
    Vue.config.globalProperties.$veeHandler = null;
  }
  if (Vue.config.globalProperties._ignoreImmediate === undefined) {
    Vue.config.globalProperties._ignoreImmediate = false;
  }
  if (Vue.config.globalProperties._resolvedRules === undefined) {
    Vue.config.globalProperties._resolvedRules = null;
  }
  if (Vue.config.globalProperties._inputEventName === undefined) {
    Vue.config.globalProperties._inputEventName = "input";
  }
}

const suppressedRuntimeWarnings = [
  'Property "_ignoreImmediate" was accessed during render but is not defined on instance.',
  'Property "$veeOnInput" was accessed during render but is not defined on instance.',
  'Property "$veeOnBlur" was accessed during render but is not defined on instance.',
  'Property "$veeHandler" was accessed during render but is not defined on instance.',
  'Property "_resolvedRules" was accessed during render but is not defined on instance.',
  'Property "_inputEventName" was accessed during render but is not defined on instance.',
  "has already been registered in target app.",
  "provide() can only be used inside setup().",
  "VueClickaway 2.2.2 only supports Vue 2.x"
];

if (Vue.config) {
  const previousWarnHandler = Vue.config.warnHandler;
  Vue.config.warnHandler = (msg, instance, trace) => {
    const message = String(msg || "");
    if (suppressedRuntimeWarnings.some((pattern) => message.includes(pattern))) {
      return;
    }

    if (previousWarnHandler) {
      previousWarnHandler(message, instance, trace);
      return;
    }

    console.warn(`[Vue warn]: ${message}${trace || ""}`);
  };
}

const suppressedConsoleWarnings = [
  "[vue-router] In Vue Router 4, the v-slot API will by default wrap its content with an <a> element.",
  "has already been registered in target app.",
  "Slow network is detected.",
  "Fallback font will be used while loading:"
];

if (!console.__compatWarnPatched) {
  const originalConsoleWarn = console.warn.bind(console);
  console.warn = (...args) => {
    const message = typeof args[0] === "string" ? args[0] : "";
    if (suppressedConsoleWarnings.some((pattern) => message.includes(pattern))) {
      return;
    }
    originalConsoleWarn(...args);
  };
  console.__compatWarnPatched = true;
}

export function attachStore(store) {
  // Ensure $store is always available on Vue instances (compat + Vuex 3)
  Vue.prototype.$store = store;
  if (Vue.config && Vue.config.globalProperties) {
    Vue.config.globalProperties.$store = store;
  }

  // Extra safety: inject store into instances even if Vuex install hook didn't run.
  Vue.mixin({
    beforeCreate() {
      if (!this.$store) {
        if (this.$options && this.$options.store) {
          this.$store = this.$options.store;
        } else if (this.$parent && this.$parent.$store) {
          this.$store = this.$parent.$store;
        } else if (Vue.config && Vue.config.globalProperties && Vue.config.globalProperties.$store) {
          this.$store = Vue.config.globalProperties.$store;
        }
      }
    }
  });
}

export default Vue;
