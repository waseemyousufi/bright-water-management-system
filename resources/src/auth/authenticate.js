import VueCookies from "vue-cookies";

export default (to, from, next) => {
  let accessToken = VueCookies.isKey("inventra_erp_token");
  if (!accessToken) {
    next("/app/sessions/signIn");
  } else {
    return next();
  }
};
