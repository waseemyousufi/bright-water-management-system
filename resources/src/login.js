import Vue from "./compat";
import { defineAsyncComponent } from "vue";
import store from "./store";
import router from "./router";
import axios from "axios";
import { ValidationObserver, ValidationProvider, extend, localize } from 'vee-validate';
import * as rules from "vee-validate/dist/rules";
import installBootstrapVueOnce from "./plugins/bootstrapVue";
import "bootstrap/dist/css/bootstrap.css";
import "bootstrap-vue/dist/bootstrap-vue.css";
installBootstrapVueOnce(Vue);
import "./assets/styles/sass/themes/lite-purple.scss";
import "./assets/styles/rtl-language-fixes.css";

Vue.component(
  "large-sidebar",
  defineAsyncComponent(() =>
    import(/* webpackChunkName: "largeSidebar" */ "./containers/layouts/largeSidebar/index.vue")
  )
);

Vue.component(
  "customizer",
  defineAsyncComponent(() =>
    import(/* webpackChunkName: "customizer" */ "./components/common/customizer.vue")
  )
);
Vue.component("vue-perfect-scrollbar", defineAsyncComponent(() =>
  import(/* webpackChunkName: "vue-perfect-scrollbar" */ "vue-perfect-scrollbar")
)
);
import Meta from "vue-meta";

Vue.use(Meta, {
  keyName: "metaInfo",
  attribute: "data-vue-meta",
  ssrAttribute: "data-vue-meta-server-rendered",
  tagIDKeyName: "vmid",
  refreshOnceOnNavigation: true
});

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

window.axios = axios;
window.axios.defaults.baseURL = '';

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

window.Fire = new Vue();

import { i18n } from "./plugins/i18n";
import { applyLocaleDirection } from "./utils/language-direction";

import LoginComponent from "./views/app/sessions/signIn.vue";
import ForgotComponent from "./views/app/sessions/forgot.vue";
import ResetComponent from "./views/app/sessions/reset.vue";

Vue.component('login-component', LoginComponent);
Vue.component('forgot-component', ForgotComponent);
Vue.component('reset-component', ResetComponent);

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

var login = new Vue({
  store,
  i18n,
  router:router,  
});

login.$mount("#login");

