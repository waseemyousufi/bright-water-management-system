import BootstrapVue from "bootstrap-vue/dist/bootstrap-vue.esm.js";
import BootstrapVueIcons from "bootstrap-vue/dist/bootstrap-vue-icons.esm.js";

const BOOTSTRAP_VUE_INSTALL_FLAG = "__STOCKY_BOOTSTRAP_VUE_INSTALLED__";

export default function installBootstrapVueOnce(Vue) {
  const globalScope =
    typeof globalThis !== "undefined"
      ? globalThis
      : typeof window !== "undefined"
        ? window
        : {};

  if (globalScope[BOOTSTRAP_VUE_INSTALL_FLAG]) {
    return;
  }

  Vue.use(BootstrapVue);
  Vue.use(BootstrapVueIcons);
  globalScope[BOOTSTRAP_VUE_INSTALL_FLAG] = true;
}
