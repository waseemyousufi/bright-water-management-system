import Vue from "./compat";
import store from "./store";
import App from "./App.vue";
import router from "./router";
import Auth from './auth/index.js';
import axios from "axios";
import installBootstrapVueOnce from "./plugins/bootstrapVue";
import "bootstrap/dist/css/bootstrap.css";
import "bootstrap-vue/dist/bootstrap-vue.css";
// Ensure global theme styles are always loaded.
import "./assets/styles/sass/themes/lite-purple.scss";
import "./assets/styles/rtl-language-fixes.css";
window.auth = new Auth();
import { ValidationObserver, ValidationProvider, extend, localize } from 'vee-validate';
import * as rules from "vee-validate/dist/rules";

localize({
  en: {
    messages: {
      required: 'This field is required',
      required_if: 'This field is required',
      regex: 'This field must be a valid',
      mimes: `This field must have a valid file type.`,
      size: (_, { size }) => `This field size must be less than ${size}.`,
      min: 'This field must have no less than {length} characters',
      max: (_, { length }) => `This field must have no more than ${length} characters`
    }
  },
});
// Install VeeValidate rules and localization
Object.keys(rules).forEach(rule => {
  extend(rule, rules[rule]);
});

// Register it globally
Vue.component("ValidationObserver", ValidationObserver);
Vue.component('ValidationProvider', ValidationProvider);

installBootstrapVueOnce(Vue);

import StockyKit from "./plugins/stocky.kit";
Vue.use(StockyKit);

import VueExcelXlsxSafe from "./plugins/VueExcelXlsxSafe.vue";
Vue.component("vue-excel-xlsx", VueExcelXlsxSafe);

window.axios = axios;
window.axios.defaults.baseURL = '/api/';

window.axios.defaults.withCredentials = true;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

axios.interceptors.response.use((response) => {

  return response;
}, (error) => {
  if (error.response && error.response.data) {
    if (error.response.status === 401) {
      window.location.href='/login';
    }

    if (error.response.status === 404) {
      router.push({ name: 'NotFound' });
    }
    if (error.response.status === 403) {
      router.push({ name: 'not_authorize' });
    }

    return Promise.reject(error.response.data);
  }
  return Promise.reject(error.message);
});

import vSelect from 'vue-select'
Vue.component('v-select', vSelect)
import 'vue-select/dist/vue-select.css';

import '@trevoreyre/autocomplete-vue/dist/style.css';

window.Fire = new Vue();

import Breadcumb from "./components/breadcumb.vue";
import { i18n } from "./plugins/i18n";
import { applyLocaleDirection } from "./utils/language-direction";

Vue.component("breadcumb", Breadcumb);

function getAppBasePath() {
  const meta = document.querySelector('meta[name="app-base-path"]');
  const rawPath = meta ? String(meta.getAttribute("content") || "").trim() : "";
  if (!rawPath || rawPath === "/") {
    return "";
  }
  return `/${rawPath.replace(/^\/+|\/+$/g, "")}`;
}

const appBasePath = getAppBasePath();

function withAppBase(path) {
  if (typeof path !== "string" || !path.startsWith("/")) {
    return path;
  }
  return appBasePath ? `${appBasePath}${path}` : path;
}

function normalizeImageSrc(src) {
  if (typeof src !== "string" || !src.startsWith("/images/")) {
    return src;
  }
  return withAppBase(src);
}

function patchImageSrc(imgElement) {
  if (!imgElement || typeof imgElement.getAttribute !== "function") {
    return;
  }
  const currentSrc = imgElement.getAttribute("src");
  const normalizedSrc = normalizeImageSrc(currentSrc);
  if (normalizedSrc && normalizedSrc !== currentSrc) {
    imgElement.setAttribute("src", normalizedSrc);
  }
}

function installImagePathGuards() {
  const defaultImage = withAppBase("/images/no-image.png");
  const defaultAvatar = withAppBase("/images/avatar/no_avatar.png");

  const applyForNode = (node) => {
    if (!node || node.nodeType !== 1) {
      return;
    }
    if (node.tagName === "IMG") {
      patchImageSrc(node);
    }
    if (typeof node.querySelectorAll === "function") {
      node.querySelectorAll('img[src^="/images/"]').forEach(patchImageSrc);
    }
  };

  document.querySelectorAll('img[src^="/images/"]').forEach(patchImageSrc);

  const observer = new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
      if (mutation.type === "attributes" && mutation.target.tagName === "IMG") {
        patchImageSrc(mutation.target);
      }
      if (mutation.type === "childList") {
        mutation.addedNodes.forEach(applyForNode);
      }
    });
  });

  observer.observe(document.documentElement, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ["src"],
  });

  document.addEventListener(
    "error",
    (event) => {
      const target = event.target;
      if (!target || target.tagName !== "IMG") {
        return;
      }

      const src = target.getAttribute("src") || "";
      if (!src || target.dataset.fallbackApplied === "1") {
        return;
      }
      if (!src.includes("/images/")) {
        return;
      }

      const fallback = src.includes("/images/avatar/") ? defaultAvatar : defaultImage;
      if (!fallback || src === fallback) {
        return;
      }

      target.dataset.fallbackApplied = "1";
      target.setAttribute("src", fallback);
    },
    true
  );
}

installImagePathGuards();




Vue.config.productionTip = false;
Vue.config.silent = true;
Vue.config.devtools = false;

const initialLanguage = store.state.language.language || i18n.locale;
i18n.locale = initialLanguage;
applyLocaleDirection(initialLanguage);
store.watch(
  (state) => state.language && state.language.language,
  (language) => {
    const resolvedLanguage = language || "en";
    if (i18n.locale !== resolvedLanguage) {
      i18n.locale = resolvedLanguage;
    }
    applyLocaleDirection(resolvedLanguage);
  },
  { immediate: true }
);
if (i18n.vm && typeof i18n.vm.$watch === "function") {
  i18n.vm.$watch(
    "locale",
    (locale) => {
      applyLocaleDirection(locale);
    },
    { immediate: true }
  );
}

new Vue({
  store,
  router,
  i18n,
  render: h => h(App),
}).$mount("#app");

