<template>
  <div class="auth-layout-wrap">
    <div class="auth-content">
      <div class="card o-hidden">
        <div class="row">
          <div class="col-md-12">
            <div class="p-4">
              <div class="auth-logo text-center mb-30">
                <img :src="'/images/logo.png'">
              </div>
              <h1 class="mb-3 text-18">{{$t('SignIn')}}</h1>
              <b-form @submit.prevent="Submit_Login">
                <b-form-group :label="$t('Email_Address')" class="text-12">
                  <b-form-input
                    :state="errors.email ? false : null"
                    aria-describedby="Email-feedback"
                    class="form-control-rounded"
                    type="text"
                    v-model="email"
                    email
                  ></b-form-input>
                  <b-form-invalid-feedback id="Email-feedback">{{ errors.email }}</b-form-invalid-feedback>
                </b-form-group>

                <b-form-group :label="$t('password')" class="text-12">
                  <b-form-input
                    :state="errors.password ? false : null"
                    aria-describedby="Password-feedback"
                    class="form-control-rounded"
                    type="password"
                    v-model="password"
                  ></b-form-input>
                  <b-form-invalid-feedback id="Password-feedback">{{ errors.password }}</b-form-invalid-feedback>
                </b-form-group>

                <b-button
                  type="submit"
                  tag="button"
                  class="btn-rounded btn-block mt-2"
                  variant="primary mt-2"
                  :disabled="loading"
                >{{$t('SignIn')}}</b-button>
                <div v-once class="typo__p" v-if="loading">
                  <div class="spinner sm spinner-primary mt-3"></div>
                </div>
              </b-form>

              <div class="mt-3 text-center">
                <a href="/password/reset"  class="text-muted">
                  <u>{{$t('Forgot_Password')}}</u>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
<script>
import { mapGetters, mapActions } from "vuex";
import NProgress from "nprogress";

export default {
  metaInfo: {
    title: "SignIn"
  },
  data() {
    return {
      email: "",
      password: "",
      userId: "",
      loading: false,
      errors: {
        email: "",
        password: ""
      }
    };
  },
  computed: {
    ...mapGetters(["isAuthenticated", "error"])
  },

  methods: {
    //------------- Submit Form login
    Submit_Login() {
      if (!this.validateForm()) {
        this.makeToast(
          "danger",
          this.$t("Please_fill_the_form_correctly"),
          this.$t("Failed")
        );
        return;
      }
      this.Login();
    },

    validateForm() {
      this.errors.email = this.email ? "" : "This field is required";
      this.errors.password = this.password ? "" : "This field is required";
      return !this.errors.email && !this.errors.password;
    },

    Login() {
      let self = this;
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      self.loading = true;
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfHeader = csrfMeta
        ? { "X-CSRF-TOKEN": csrfMeta.getAttribute("content") }
        : {};
      axios
        .post(
          "/login",
          {
            email: self.email,
            password: self.password
          },
          {
            baseURL: "",
            headers: csrfHeader
          }
        )
        .then(() =>
          axios
            .post(
              "/api/getAccessToken",
              {
                email: self.email,
                password: self.password
              },
              {
                baseURL: ""
              }
            )
            .then(response => {
              const token =
                response && response.data ? response.data.inventra_erp_token : null;
              if (!token) {
                return null;
              }

              localStorage.setItem("inventra_erp_token", token);
              axios.defaults.headers.common["Authorization"] = "Bearer " + token;

              return axios
                .get("/api/get_user_auth", { baseURL: "" })
                .then(authRes => {
                  const permissions =
                    authRes && authRes.data ? authRes.data.permissions : null;
                  if (permissions) {
                    localStorage.setItem(
                      "inventra_erp_permissions",
                      JSON.stringify(
                        Array.isArray(permissions)
                          ? permissions
                          : Object.values(permissions)
                      )
                    );
                  }
                })
                .catch(() => null);
            })
            .catch(() => null)
        )
        .then(() => {
          this.makeToast(
            "success",
            this.$t("Successfully_Logged_In"),
            this.$t("Success")
          );

          window.location = "/";

          NProgress.done();
          this.loading = false;
        })
        .catch(error => {
          NProgress.done();
          this.loading = false;

          const message = this.resolveLoginError(error);

          this.makeToast("danger", message, this.$t("Failed"));
        });
    },

    resolveLoginError(error) {
      const fallback = this.$t("Incorrect_Login");
      if (!error) {
        return fallback;
      }

      if (typeof error === "string") {
        return error;
      }

      if (error.message) {
        return error.message;
      }

      if (error.errors && typeof error.errors === "object") {
        const firstKey = Object.keys(error.errors)[0];
        const firstError =
          firstKey && Array.isArray(error.errors[firstKey])
            ? error.errors[firstKey][0]
            : null;
        if (firstError) {
          return firstError;
        }
      }

      if (error.response && error.response.data && error.response.data.message) {
        return error.response.data.message;
      }

      return fallback;
    },

    //------ Toast
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    }
  }
};
</script>
