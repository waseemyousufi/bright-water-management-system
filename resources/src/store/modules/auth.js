import axios from 'axios'
import router from "./../../router";
import { i18n } from "../../plugins/i18n";


const state = {
    isAuthenticated:false,
    Permissions: null,
    user: {},
    loading: false,
    error: null,
    notifs:0,
    Default_Language:'en',
};


const getters = {
    isAuthenticated: state => state.isAuthenticated,
    currentUser: state => state.user,
    currentUserPermissions: state => state.Permissions,
    loading: state => state.loading,
    notifs_alert: state => state.notifs,
    DefaultLanguage: state => state.Default_Language,
    error: state => state.error
};

const mutations = {
    setLoading(state, data) {
        state.loading = data;
        state.error = null;
    },
    setError(state, data) {
        state.error = data;
        state.loggedInUser = null;
        state.loading = false;
    },
    clearError(state) {
        state.error = null;
    },
   
    setPermissions(state, Permissions) {
        state.Permissions = Permissions;
    },

   
    setUser(state, user) {
        state.user = user;
    },


    SetDefaultLanguage(state, Language) {
        state.Default_Language = Language || "en";
    },

    Notifs_alert(state, notifs) {
        state.notifs = notifs;
    },


    logout(state) {
        state.user = null;
        state.Permissions = null;
        state.loggedInUser = null;
        state.loading = false;
        state.error = null;
    },
};

const actions = {

    async refreshUserPermissions(context) {

        await axios.get("get_user_auth").then((userAuth) => {
            let Permissions = userAuth.data.permissions
            let user = userAuth.data.user
            let notifs = userAuth.data.notifs
            let default_language = userAuth.data.user.default_language

            const selectedLanguage = context.dispatch(
                "language/setLanguage",
                default_language,
                { root: true }
            );

            context.commit('setPermissions', Permissions)
            context.commit('setUser', user)
            context.commit('Notifs_alert', notifs)
            Promise.resolve(selectedLanguage).then((resolvedLanguage) => {
                i18n.locale = resolvedLanguage;
                context.commit('SetDefaultLanguage', resolvedLanguage)
            });
        }).catch(() => {
            context.commit('setPermissions', null)
            context.commit('setallmodules', null)
            context.commit('setUser', null)
            context.commit('Notifs_alert', null)
            Promise.resolve(
                context.dispatch("language/setLanguage", "en", { root: true })
            ).then((resolvedLanguage) => {
                i18n.locale = resolvedLanguage;
                context.commit('SetDefaultLanguage', resolvedLanguage)
            });
        });
    },

    logout({ commit }) {

        axios({method:'post',  url: '/logout', baseURL: '' })
          .then((userData) => {
            window.location.href='/login';
        })
    },
};

export default {
    state,
    getters,
    actions,
    mutations
};
