"use strict";
(self["webpackChunk"] = self["webpackChunk"] || []).push([["moneyAccount"],{

/***/ "./node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!./node_modules/vue-loader/lib/index.js??vue-loader-options!./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=script&lang=js":
/*!*********************************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!./node_modules/vue-loader/lib/index.js??vue-loader-options!./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=script&lang=js ***!
  \*********************************************************************************************************************************************************************************************************************/
/***/ ((__unused_webpack_module, __webpack_exports__, __webpack_require__) => {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "default": () => (__WEBPACK_DEFAULT_EXPORT__)
/* harmony export */ });
/* harmony import */ var nprogress__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! nprogress */ "./node_modules/nprogress/nprogress.js");
/* harmony import */ var nprogress__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(nprogress__WEBPACK_IMPORTED_MODULE_0__);
function _typeof(obj) { "@babel/helpers - typeof"; return _typeof = "function" == typeof Symbol && "symbol" == typeof Symbol.iterator ? function (obj) { return typeof obj; } : function (obj) { return obj && "function" == typeof Symbol && obj.constructor === Symbol && obj !== Symbol.prototype ? "symbol" : typeof obj; }, _typeof(obj); }
function ownKeys(object, enumerableOnly) { var keys = Object.keys(object); if (Object.getOwnPropertySymbols) { var symbols = Object.getOwnPropertySymbols(object); enumerableOnly && (symbols = symbols.filter(function (sym) { return Object.getOwnPropertyDescriptor(object, sym).enumerable; })), keys.push.apply(keys, symbols); } return keys; }
function _objectSpread(target) { for (var i = 1; i < arguments.length; i++) { var source = null != arguments[i] ? arguments[i] : {}; i % 2 ? ownKeys(Object(source), !0).forEach(function (key) { _defineProperty(target, key, source[key]); }) : Object.getOwnPropertyDescriptors ? Object.defineProperties(target, Object.getOwnPropertyDescriptors(source)) : ownKeys(Object(source)).forEach(function (key) { Object.defineProperty(target, key, Object.getOwnPropertyDescriptor(source, key)); }); } return target; }
function _defineProperty(obj, key, value) { key = _toPropertyKey(key); if (key in obj) { Object.defineProperty(obj, key, { value: value, enumerable: true, configurable: true, writable: true }); } else { obj[key] = value; } return obj; }
function _toPropertyKey(arg) { var key = _toPrimitive(arg, "string"); return _typeof(key) === "symbol" ? key : String(key); }
function _toPrimitive(input, hint) { if (_typeof(input) !== "object" || input === null) return input; var prim = input[Symbol.toPrimitive]; if (prim !== undefined) { var res = prim.call(input, hint || "default"); if (_typeof(res) !== "object") return res; throw new TypeError("@@toPrimitive must return a primitive value."); } return (hint === "string" ? String : Number)(input); }

/* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = ({
  metaInfo: {
    title: "Currency"
  },
  data: function data() {
    return {
      isLoading: true,
      SubmitProcessing: false,
      serverParams: {
        columnFilters: {},
        sort: {
          field: "id",
          type: "desc"
        },
        page: 1,
        perPage: 10
      },
      selectedIds: [],
      totalRows: "",
      currencies: [],
      search: "",
      limit: "10",
      moneyAccounts: [],
      editmode: false,
      currentCurrencyIndex: 0,
      account: {
        id: "",
        name: "",
        amount: "",
        currency: 1,
        currency_id: ""
      },
      fromAccount: {
        id: "",
        amount: "",
        currency: ""
      },
      accountTwo: {
        id: "",
        amount: "",
        currency: ""
      }
    };
  },
  computed: {
    processedData: function processedData() {
      // (${row.currency})
      return this.moneyAccounts.map(function (row) {
        return _objectSpread(_objectSpread({}, row), {}, {
          nameWithCurrency: "".concat(row.name, "  "),
          amountWithCurrency: "".concat(row.amount, "  (").concat(row.currency, ")")
        });
      });
    },
    columns: function columns() {
      return [{
        label: this.$t("AccountName"),
        field: "nameWithCurrency",
        tdClass: "text-left",
        thClass: "text-left"
      }, {
        label: this.$t("Amount"),
        field: "amountWithCurrency",
        tdClass: "text-left",
        thClass: "text-left"
      }, {
        label: this.$t("currency"),
        field: "currency",
        tdClass: "text-left",
        thClass: "text-left"
      }, {
        label: this.$t("Action"),
        field: "actions",
        html: true,
        tdClass: "text-right",
        thClass: "text-right",
        sortable: false
      }];
    }
  },
  methods: {
    handleChangeCurrency: function handleChangeCurrency() {
      var _this = this;
      // [this.account.currentCurrencyIndex]
      var index = this.currencies.findIndex(function (currency) {
        return currency.id === _this.account.currency;
      });
      this.currentCurrencyIndex = index;
      // Now 'index' contains the index of the currency, or -1 if not found
    },
    handleChangefromAccount: function handleChangefromAccount(account) {
      var MoneyAccountId = account;
      this.fromAccount.currency = this.moneyAccounts.filter(function (account) {
        return account.id === MoneyAccountId;
      })[0].currency;
      console.log(this.fromAccount);
    },
    handleChangeAccountTwo: function handleChangeAccountTwo(account) {
      var MoneyAccountId = account;
      this.accountTwo.currency = this.moneyAccounts.filter(function (account) {
        return account.id === MoneyAccountId;
      })[0].currency;
      console.log(this.accountTwo);
    },
    //---- update Params Table
    updateParams: function updateParams(newProps) {
      this.serverParams = Object.assign({}, this.serverParams, newProps);
    },
    //---- Event Page Change
    onPageChange: function onPageChange(_ref) {
      var currentPage = _ref.currentPage;
      if (this.serverParams.page !== currentPage) {
        this.updateParams({
          page: currentPage
        });
        this.Get_MoneyAccount(currentPage);
      }
    },
    //---- Event Per Page Change
    onPerPageChange: function onPerPageChange(_ref2) {
      var currentPerPage = _ref2.currentPerPage;
      if (this.limit !== currentPerPage) {
        this.limit = currentPerPage;
        this.updateParams({
          page: 1,
          perPage: currentPerPage
        });
        this.Get_MoneyAccount(1);
      }
    },
    //---- Event Select Rows
    selectionChanged: function selectionChanged(_ref3) {
      var _this2 = this;
      var selectedRows = _ref3.selectedRows;
      this.selectedIds = [];
      selectedRows.forEach(function (row, index) {
        _this2.selectedIds.push(row.id);
      });
    },
    //---- Event on SortChange
    onSortChange: function onSortChange(params) {
      this.updateParams({
        sort: {
          type: params[0].type,
          field: params[0].field
        }
      });
      this.Get_MoneyAccount(this.serverParams.page);
    },
    //---- Event on Search
    onSearch: function onSearch(value) {
      this.search = value.searchTerm;
      this.Get_MoneyAccount(this.serverParams.page);
    },
    //---- Validation State Form
    getValidationState: function getValidationState(_ref4) {
      var dirty = _ref4.dirty,
        validated = _ref4.validated,
        _ref4$valid = _ref4.valid,
        valid = _ref4$valid === void 0 ? null : _ref4$valid;
      return dirty || validated ? valid : null;
    },
    //------------- Submit Validation Create & Edit Currency
    Submit_MoneyAccount: function Submit_MoneyAccount() {
      var _this3 = this;
      this.$refs.create_account.validate().then(function (success) {
        if (!success) {
          _this3.makeToast("danger", _this3.$t("Please_fill_the_form_correctly"), _this3.$t("Failed"));
        } else {
          if (!_this3.editmode) {
            _this3.Create_moneyAccount();
          } else {
            _this3.Update_MoneyAccount();
          }
        }
      });
    },
    Submit_Exchange: function Submit_Exchange() {
      var _this4 = this;
      this.$refs.Create_Exchange.validate().then(function (success) {
        if (!success) {
          _this4.makeToast('danger', _this4.$t("Please_fill_the_form_correctly"), _this4.$t("Failed"));
        } else {
          _this4.SubmitProcessing = true;
          axios.post("money_accounts/exchange", {
            fromAccount: _this4.fromAccount,
            toAccount: _this4.accountTwo
          }).then(function (response) {
            _this4.SubmitProcessing = false;
            Fire.$emit("Event_MoneyExchange");
            _this4.makeToast("success", _this4.$t("Create.TitleMoneyAccount"), _this4.$t("Success"));
          })["catch"](function (error) {
            _this4.SubmitProcessing = false;
            _this4.makeToast("danger", _this4.$t("InvalidData"), _this4.$t("Failed"));
          });
        }
      });
    },
    //------ Toast
    makeToast: function makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },
    //------------------------------ Modal (create Currency) -------------------------------\\
    New_MoneyAccount: function New_MoneyAccount() {
      this.reset_Form();
      this.editmode = false;
      this.$bvModal.show("New_MoneyAccount");
    },
    // ----------------------------- Modal (Create Exchanges) -----------------------------\\
    New_Exchange: function New_Exchange() {
      this.$bvModal.show("New_Exchange");
    },
    //------------------------------ Modal (Update Currency) -------------------------------\\
    Edit_MoneyAccount: function Edit_MoneyAccount(account) {
      // console.log(account);
      // this.Get_MoneyAccount(this.serverParams.page);
      this.reset_Form();
      this.account = account;
      this.editmode = true;
      console.log(this.moneyAccounts);
      this.$bvModal.show("New_MoneyAccount");
    },
    //--------------------------Get ALL moneyAccounts ---------------------------\\
    Get_MoneyAccount: function Get_MoneyAccount(page) {
      var _this5 = this;
      // Start the progress bar.
      nprogress__WEBPACK_IMPORTED_MODULE_0___default().start();
      nprogress__WEBPACK_IMPORTED_MODULE_0___default().set(0.1);
      axios.get(
      // "money_accounts")
      "money_accounts?page=" + page + "&SortField=" + this.serverParams.sort.field + "&SortType=" + this.serverParams.sort.type + "&search=" + this.search + "&limit=" + this.limit).then(function (response) {
        _this5.moneyAccounts = response.data.money_accounts;
        _this5.currencies = response.data.currencies;
        _this5.totalRows = 10;
        _this5.currentCurrencyIndex = 0;

        // console.log(this.moneyAccounts);
        // Complete the animation of theprogress bar.
        nprogress__WEBPACK_IMPORTED_MODULE_0___default().done();
        _this5.isLoading = false;
      })["catch"](function (response) {
        // Complete the animation of theprogress bar.
        nprogress__WEBPACK_IMPORTED_MODULE_0___default().done();
        setTimeout(function () {
          _this5.isLoading = false;
        }, 500);
      });
    },
    //----------------------------------Create new currency ----------------\\
    Create_moneyAccount: function Create_moneyAccount() {
      var _this6 = this;
      this.SubmitProcessing = true;
      axios.post("money_accounts", {
        name: this.account.name,
        amount: this.account.amount,
        currency_id: this.account.currency,
        updateMode: this.editmode
      }).then(function (response) {
        _this6.SubmitProcessing = false;
        Fire.$emit("Event_MoneyAccount");
        _this6.makeToast("success", _this6.$t("Create.TitleMoneyAccount"), _this6.$t("Success"));
      })["catch"](function (error) {
        _this6.SubmitProcessing = false;
        _this6.makeToast("danger", _this6.$t("InvalidData"), _this6.$t("Failed"));
      });
    },
    //---------------------------------- Update Currency ----------------\\
    Update_MoneyAccount: function Update_MoneyAccount() {
      var _this7 = this;
      this.SubmitProcessing = true;
      // console.log();
      axios.put("money_accounts/" + this.account.id, {
        name: this.account.name,
        amount: this.account.amount,
        currency_id: this.account.currency_id,
        updateMode: this.editmode
      }).then(function (response) {
        _this7.SubmitProcessing = false;
        Fire.$emit("Event_MoneyAccount");
        _this7.makeToast("success", _this7.$t("Update.TitleMoneyAccount"), _this7.$t("Success"));
      })["catch"](function (error) {
        _this7.SubmitProcessing = false;
        _this7.makeToast("danger", _this7.$t("InvalidData"), _this7.$t("Failed"));
      });
    },
    //--------------------------- reset Form ----------------\\
    reset_Form: function reset_Form() {
      this.account = {
        id: "",
        name: "",
        amount: ""
      };
    },
    //--------------------------- Remove Money Account----------------\\
    Remove_MoneyAccount: function Remove_MoneyAccount(id) {
      var _this8 = this;
      this.$swal({
        title: this.$t("Delete.Title"),
        text: this.$t("Delete.Text"),
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: this.$t("Delete.cancelButtonText"),
        confirmButtonText: this.$t("Delete.confirmButtonText")
      }).then(function (result) {
        if (result.value) {
          axios["delete"]("money_accounts/" + id).then(function () {
            _this8.$swal(_this8.$t("Delete.Deleted"), _this8.$t("Delete.TitleMoneyAccount"), "success");
            Fire.$emit("Delete_MoneyAccount");
          })["catch"](function () {
            _this8.$swal(_this8.$t("Delete.Failed"), _this8.$t("Delete.Therewassomethingwronge"), "warning");
          });
        }
      });
    },
    //---- Delete currency by selection
    delete_by_selected: function delete_by_selected() {
      var _this9 = this;
      this.$swal({
        title: this.$t("Delete.Title"),
        text: this.$t("Delete.Text"),
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: this.$t("Delete.cancelButtonText"),
        confirmButtonText: this.$t("Delete.confirmButtonText")
      }).then(function (result) {
        if (result.value) {
          // Start the progress bar.
          nprogress__WEBPACK_IMPORTED_MODULE_0___default().start();
          nprogress__WEBPACK_IMPORTED_MODULE_0___default().set(0.1);
          axios.post("money_accounts/delete/by_selection", {
            selectedIds: _this9.selectedIds
          }).then(function () {
            _this9.$swal(_this9.$t("Delete.Deleted"), _this9.$t("Delete.TitleMoneyAccount"), "success");
            Fire.$emit("Delete_MoneyAccount");
          })["catch"](function () {
            // Complete the animation of theprogress bar.
            setTimeout(function () {
              return nprogress__WEBPACK_IMPORTED_MODULE_0___default().done();
            }, 500);
            _this9.$swal(_this9.$t("Delete.Failed"), _this9.$t("Delete.Therewassomethingwronge"), "warning");
          });
        }
      });
    }
  },
  //end Methods

  //----------------------------- Created function-------------------

  created: function created() {
    var _this10 = this;
    this.Get_MoneyAccount(1);
    Fire.$on("Event_MoneyAccount", function () {
      setTimeout(function () {
        _this10.Get_MoneyAccount(_this10.serverParams.page);
        _this10.$bvModal.hide("New_MoneyAccount");
      }, 500);
    });
    Fire.$on("Delete_MoneyAccount", function () {
      setTimeout(function () {
        _this10.Get_MoneyAccount(_this10.serverParams.page);
      }, 500);
    });
    Fire.$on("Event_MoneyExchange", function () {
      setTimeout(function () {
        _this10.Get_MoneyAccount(_this10.serverParams.page);
        _this10.$bvModal.hide("New_Exchange");
      }, 500);
    });
  }
});

/***/ }),

/***/ "./node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!./node_modules/vue-loader/lib/loaders/templateLoader.js??ruleSet[1].rules[2]!./node_modules/vue-loader/lib/index.js??vue-loader-options!./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=template&id=016dc6ac":
/*!********************************************************************************************************************************************************************************************************************************************************************************************************!*\
  !*** ./node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!./node_modules/vue-loader/lib/loaders/templateLoader.js??ruleSet[1].rules[2]!./node_modules/vue-loader/lib/index.js??vue-loader-options!./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=template&id=016dc6ac ***!
  \********************************************************************************************************************************************************************************************************************************************************************************************************/
/***/ ((__unused_webpack_module, __webpack_exports__, __webpack_require__) => {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "render": () => (/* binding */ render),
/* harmony export */   "staticRenderFns": () => (/* binding */ staticRenderFns)
/* harmony export */ });
var render = function render() {
  var _vm = this,
    _c = _vm._self._c;
  return _c("div", {
    staticClass: "main-content"
  }, [_c("breadcumb", {
    attrs: {
      page: _vm.$t("MoneyAccount"),
      folder: _vm.$t("Settings")
    }
  }), _vm._v(" "), _vm.isLoading ? _c("div", {
    staticClass: "loading_page spinner spinner-primary mr-3"
  }) : _vm._e(), _vm._v(" "), !_vm.isLoading ? _c("b-card", {
    staticClass: "wrapper"
  }, [_c("vue-good-table", {
    attrs: {
      mode: "remote",
      columns: _vm.columns,
      "search-options": {
        enabled: true,
        placeholder: "search table"
      },
      totalRows: _vm.totalRows,
      rows: _vm.processedData,
      "select-options": {
        enabled: true,
        clearSelectionText: ""
      },
      "pagination-options": {
        enabled: true,
        mode: "records",
        nextLabel: "next",
        prevLabel: "prev"
      },
      styleClass: "table-hover tableOne vgt-table"
    },
    on: {
      "on-page-change": _vm.onPageChange,
      "on-per-page-change": _vm.onPerPageChange,
      "on-sort-change": _vm.onSortChange,
      "on-search": _vm.onSearch,
      "on-selected-rows-change": _vm.selectionChanged
    },
    scopedSlots: _vm._u([{
      key: "table-row",
      fn: function fn(props) {
        return [props.column.field == "actions" ? _c("span", [_c("a", {
          directives: [{
            name: "b-tooltip",
            rawName: "v-b-tooltip.hover",
            modifiers: {
              hover: true
            }
          }],
          attrs: {
            title: "Edit"
          },
          on: {
            click: function click($event) {
              return _vm.Edit_MoneyAccount(props.row);
            }
          }
        }, [_c("i", {
          staticClass: "i-Edit text-25 text-success"
        })])]) : _vm._e()];
      }
    }], null, false, 1203585241)
  }, [_c("div", {
    staticClass: "mt-2 mb-3",
    attrs: {
      slot: "table-actions"
    },
    slot: "table-actions"
  }, [_c("b-button", {
    staticClass: "btn-rounded",
    attrs: {
      variant: "btn btn-primary btn-icon m-1"
    },
    on: {
      click: function click($event) {
        return _vm.New_Exchange();
      }
    }
  }, [_c("i", {
    staticClass: "i-Add"
  }), _vm._v("\n                    " + _vm._s(_vm.$t("MoneyTransfer")) + "\n                ")]), _vm._v(" "), _c("b-button", {
    staticClass: "btn-rounded",
    attrs: {
      variant: "btn btn-primary btn-icon m-1"
    },
    on: {
      click: function click($event) {
        return _vm.New_MoneyAccount();
      }
    }
  }, [_c("i", {
    staticClass: "i-Add"
  }), _vm._v("\n                    " + _vm._s(_vm.$t("Add")) + "\n                ")])], 1)])], 1) : _vm._e(), _vm._v(" "), _c("validation-observer", {
    ref: "create_account"
  }, [_c("b-modal", {
    attrs: {
      "hide-footer": "",
      size: "lg",
      id: "New_MoneyAccount",
      title: _vm.editmode ? _vm.$t("Edit") : _vm.$t("Add")
    }
  }, [_c("b-form", {
    on: {
      submit: function submit($event) {
        $event.preventDefault();
        return _vm.Submit_MoneyAccount.apply(null, arguments);
      }
    }
  }, [_c("b-row", [_c("b-col", {
    attrs: {
      md: "12"
    }
  }, [_c("validation-provider", {
    attrs: {
      name: "account name",
      rules: {
        required: true,
        min: 3
      }
    },
    scopedSlots: _vm._u([{
      key: "default",
      fn: function fn(validationContext) {
        return [_c("b-form-group", {
          attrs: {
            label: _vm.$t("AccountName") + " " + "*"
          }
        }, [_c("b-form-input", {
          attrs: {
            placeholder: _vm.$t("Enter_MoneyAccount_name"),
            state: _vm.getValidationState(validationContext),
            "aria-describedby": "Name-feedback",
            label: "Name"
          },
          model: {
            value: _vm.account.name,
            callback: function callback($$v) {
              _vm.$set(_vm.account, "name", $$v);
            },
            expression: "account.name"
          }
        }), _vm._v(" "), _c("b-form-invalid-feedback", {
          attrs: {
            id: "Name-feedback"
          }
        }, [_vm._v(_vm._s(validationContext.errors[0]))])], 1)];
      }
    }])
  })], 1), _vm._v(" "), _c("b-col", {
    attrs: {
      md: "6"
    }
  }, [_c("validation-provider", {
    attrs: {
      name: "Amount",
      rules: {
        required: true
      }
    },
    scopedSlots: _vm._u([{
      key: "default",
      fn: function fn(validationContext) {
        return [_c("b-form-group", {
          attrs: {
            label: _vm.$t("Amount") + " " + "*"
          }
        }, [_c("b-input-group", {
          attrs: {
            append: _vm.currencies[_vm.currentCurrencyIndex].code
          }
        }, [_c("b-form-input", {
          attrs: {
            placeholder: _vm.$t("Enter_Amount"),
            state: _vm.getValidationState(validationContext),
            "aria-describedby": "amount-feedback",
            label: "Amount"
          },
          model: {
            value: _vm.account.amount,
            callback: function callback($$v) {
              _vm.$set(_vm.account, "amount", $$v);
            },
            expression: "account.amount"
          }
        })], 1), _vm._v(" "), _c("b-form-invalid-feedback", {
          attrs: {
            id: "Rate-feedback"
          }
        }, [_vm._v(_vm._s(validationContext.errors[0]))])], 1)];
      }
    }])
  })], 1), _vm._v(" "), _c("b-col", {
    attrs: {
      md: "6"
    }
  }, [_c("validation-provider", {
    attrs: {
      name: "Currency",
      rules: {
        required: true
      }
    },
    scopedSlots: _vm._u([{
      key: "default",
      fn: function fn(validationContext) {
        return [_c("b-form-group", {
          attrs: {
            label: _vm.$t("currency") + " " + "*"
          }
        }, [_c("v-select", {
          attrs: {
            placeholder: _vm.$t("Choose_Currency"),
            disabled: _vm.editmode,
            options: _vm.currencies.map(function (currency) {
              return {
                label: currency.name,
                value: currency.id
              };
            }),
            reduce: function reduce(currency) {
              return currency.value;
            },
            state: _vm.getValidationState(validationContext),
            "aria-describedby": "currency-feedback"
          },
          on: {
            input: _vm.handleChangeCurrency
          },
          model: {
            value: _vm.account.currency,
            callback: function callback($$v) {
              _vm.$set(_vm.account, "currency", $$v);
            },
            expression: "account.currency"
          }
        }), _vm._v(" "), _c("b-form-invalid-feedback", {
          attrs: {
            id: "currency-feedback"
          }
        }, [_vm._v(_vm._s(validationContext.errors[0]))])], 1)];
      }
    }])
  })], 1), _vm._v(" "), _c("b-col", {
    staticClass: "mt-3",
    attrs: {
      md: "12"
    }
  }, [_c("b-button", {
    attrs: {
      variant: "primary",
      type: "submit",
      disabled: _vm.SubmitProcessing
    }
  }, [_vm._v(_vm._s(_vm.$t("submit")))]), _vm._v(" "), _vm.SubmitProcessing ? _vm._m(0) : _vm._e()], 1)], 1)], 1)], 1)], 1), _vm._v(" "), _c("validation-observer", {
    ref: "Create_Exchange"
  }, [_c("b-modal", {
    attrs: {
      "hide-footer": "",
      size: "lg",
      id: "New_Exchange",
      title: _vm.$t("MoneyTransfer")
    }
  }, [_c("b-form", {
    on: {
      submit: function submit($event) {
        $event.preventDefault();
        return _vm.Submit_Exchange.apply(null, arguments);
      }
    }
  }, [_c("b-row", [_c("b-col", {
    attrs: {
      md: "6"
    }
  }, [_c("validation-provider", {
    attrs: {
      name: "MoneyAccount",
      rules: {
        required: true
      }
    },
    scopedSlots: _vm._u([{
      key: "default",
      fn: function fn(validationContext) {
        return [_c("b-form-group", {
          attrs: {
            label: _vm.$t("MoneyAccount") + " " + "*"
          }
        }, [_c("v-select", {
          attrs: {
            placeholder: _vm.$t("Choose_MoneyAccount"),
            options: _vm.moneyAccounts.map(function (account) {
              return {
                label: account.name,
                value: account.id,
                currency: account.currency // Include currency property
              };
            }),

            reduce: function reduce(account) {
              return account.value;
            },
            state: _vm.getValidationState(validationContext),
            "aria-describedby": "currency-feedback"
          },
          on: {
            input: _vm.handleChangefromAccount
          },
          model: {
            value: _vm.fromAccount.id,
            callback: function callback($$v) {
              _vm.$set(_vm.fromAccount, "id", $$v);
            },
            expression: "fromAccount.id"
          }
        }), _vm._v(" "), _c("b-form-invalid-feedback", {
          attrs: {
            id: "currency-feedback"
          }
        }, [_vm._v(_vm._s(validationContext.errors[0]))])], 1)];
      }
    }])
  })], 1), _vm._v(" "), _c("b-col", {
    attrs: {
      md: "6"
    }
  }, [_c("validation-provider", {
    attrs: {
      name: "MoneyAccount",
      rules: {
        required: true
      }
    },
    scopedSlots: _vm._u([{
      key: "default",
      fn: function fn(validationContext) {
        return [_c("b-form-group", {
          attrs: {
            label: _vm.$t("MoneyAccount") + " " + "*"
          }
        }, [_c("v-select", {
          attrs: {
            placeholder: _vm.$t("Choose_MoneyAccount"),
            options: _vm.moneyAccounts.map(function (account) {
              return {
                label: account.name,
                value: account.id,
                currency: account.currency // Include currency property
              };
            }),

            reduce: function reduce(account) {
              return account.value;
            },
            state: _vm.getValidationState(validationContext),
            "aria-describedby": "currency-feedback"
          },
          on: {
            input: _vm.handleChangeAccountTwo
          },
          model: {
            value: _vm.accountTwo.id,
            callback: function callback($$v) {
              _vm.$set(_vm.accountTwo, "id", $$v);
            },
            expression: "accountTwo.id"
          }
        }), _vm._v(" "), _c("b-form-invalid-feedback", {
          attrs: {
            id: "currency-feedback"
          }
        }, [_vm._v(_vm._s(validationContext.errors[0]))])], 1)];
      }
    }])
  })], 1), _vm._v(" "), _c("b-col", {
    attrs: {
      md: "6"
    }
  }, [_c("validation-provider", {
    attrs: {
      name: "Amount",
      rules: {
        required: true
      }
    },
    scopedSlots: _vm._u([{
      key: "default",
      fn: function fn(validationContext) {
        return [_c("b-form-group", {
          attrs: {
            label: _vm.$t("Amount") + " " + "*"
          }
        }, [_c("b-input-group", {
          attrs: {
            append: _vm.fromAccount.currency === "" ? "USD" : _vm.fromAccount.currency
          }
        }, [_c("b-form-input", {
          attrs: {
            placeholder: _vm.$t("Enter_Amount"),
            state: _vm.getValidationState(validationContext),
            "aria-describedby": "amount-feedback",
            label: "Amount"
          },
          model: {
            value: _vm.fromAccount.amount,
            callback: function callback($$v) {
              _vm.$set(_vm.fromAccount, "amount", $$v);
            },
            expression: "fromAccount.amount"
          }
        })], 1), _vm._v(" "), _c("b-form-invalid-feedback", {
          attrs: {
            id: "Rate-feedback"
          }
        }, [_vm._v(_vm._s(validationContext.errors[0]))])], 1)];
      }
    }])
  })], 1), _vm._v(" "), _c("b-col", {
    attrs: {
      md: "6"
    }
  }, [_c("validation-provider", {
    attrs: {
      name: "Amount",
      rules: {
        required: true
      }
    },
    scopedSlots: _vm._u([{
      key: "default",
      fn: function fn(validationContext) {
        return [_c("b-form-group", {
          attrs: {
            label: _vm.$t("Amount") + " " + "*"
          }
        }, [_c("b-input-group", {
          attrs: {
            append: _vm.accountTwo.currency === "" ? "USD" : _vm.accountTwo.currency
          }
        }, [_c("b-form-input", {
          attrs: {
            placeholder: _vm.$t("Enter_Amount"),
            state: _vm.getValidationState(validationContext),
            "aria-describedby": "amount-feedback",
            label: "Amount"
          },
          model: {
            value: _vm.accountTwo.amount,
            callback: function callback($$v) {
              _vm.$set(_vm.accountTwo, "amount", $$v);
            },
            expression: "accountTwo.amount"
          }
        })], 1), _vm._v(" "), _c("b-form-invalid-feedback", {
          attrs: {
            id: "Rate-feedback"
          }
        }, [_vm._v(_vm._s(validationContext.errors[0]))])], 1)];
      }
    }])
  })], 1), _vm._v(" "), _c("b-col", {
    staticClass: "mt-3",
    attrs: {
      md: "12"
    }
  }, [_c("b-button", {
    attrs: {
      variant: "primary",
      type: "submit",
      disabled: _vm.SubmitProcessing
    }
  }, [_vm._v(_vm._s(_vm.$t("submit")))]), _vm._v(" "), _vm.SubmitProcessing ? _vm._m(1) : _vm._e()], 1)], 1)], 1)], 1)], 1)], 1);
};
var staticRenderFns = [function () {
  var _vm = this,
    _c = _vm._self._c;
  return _c("div", {
    staticClass: "typo__p"
  }, [_c("div", {
    staticClass: "spinner sm spinner-primary mt-3"
  })]);
}, function () {
  var _vm = this,
    _c = _vm._self._c;
  return _c("div", {
    staticClass: "typo__p"
  }, [_c("div", {
    staticClass: "spinner sm spinner-primary mt-3"
  })]);
}];
render._withStripped = true;


/***/ }),

/***/ "./resources/src/views/app/pages/settings/moneyAccount.vue":
/*!*****************************************************************!*\
  !*** ./resources/src/views/app/pages/settings/moneyAccount.vue ***!
  \*****************************************************************/
/***/ ((__unused_webpack_module, __webpack_exports__, __webpack_require__) => {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "default": () => (__WEBPACK_DEFAULT_EXPORT__)
/* harmony export */ });
/* harmony import */ var _moneyAccount_vue_vue_type_template_id_016dc6ac__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! ./moneyAccount.vue?vue&type=template&id=016dc6ac */ "./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=template&id=016dc6ac");
/* harmony import */ var _moneyAccount_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! ./moneyAccount.vue?vue&type=script&lang=js */ "./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=script&lang=js");
/* harmony import */ var _node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! !../../../../../../node_modules/vue-loader/lib/runtime/componentNormalizer.js */ "./node_modules/vue-loader/lib/runtime/componentNormalizer.js");





/* normalize component */
;
var component = (0,_node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_2__["default"])(
  _moneyAccount_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_1__["default"],
  _moneyAccount_vue_vue_type_template_id_016dc6ac__WEBPACK_IMPORTED_MODULE_0__.render,
  _moneyAccount_vue_vue_type_template_id_016dc6ac__WEBPACK_IMPORTED_MODULE_0__.staticRenderFns,
  false,
  null,
  null,
  null
  
)

/* hot reload */
if (false) { var api; }
component.options.__file = "resources/src/views/app/pages/settings/moneyAccount.vue"
/* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = (component.exports);

/***/ }),

/***/ "./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=script&lang=js":
/*!*****************************************************************************************!*\
  !*** ./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=script&lang=js ***!
  \*****************************************************************************************/
/***/ ((__unused_webpack_module, __webpack_exports__, __webpack_require__) => {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "default": () => (__WEBPACK_DEFAULT_EXPORT__)
/* harmony export */ });
/* harmony import */ var _node_modules_babel_loader_lib_index_js_clonedRuleSet_5_use_0_node_modules_vue_loader_lib_index_js_vue_loader_options_moneyAccount_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! -!../../../../../../node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!../../../../../../node_modules/vue-loader/lib/index.js??vue-loader-options!./moneyAccount.vue?vue&type=script&lang=js */ "./node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!./node_modules/vue-loader/lib/index.js??vue-loader-options!./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=script&lang=js");
 /* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = (_node_modules_babel_loader_lib_index_js_clonedRuleSet_5_use_0_node_modules_vue_loader_lib_index_js_vue_loader_options_moneyAccount_vue_vue_type_script_lang_js__WEBPACK_IMPORTED_MODULE_0__["default"]); 

/***/ }),

/***/ "./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=template&id=016dc6ac":
/*!***********************************************************************************************!*\
  !*** ./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=template&id=016dc6ac ***!
  \***********************************************************************************************/
/***/ ((__unused_webpack_module, __webpack_exports__, __webpack_require__) => {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "render": () => (/* reexport safe */ _node_modules_babel_loader_lib_index_js_clonedRuleSet_5_use_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ruleSet_1_rules_2_node_modules_vue_loader_lib_index_js_vue_loader_options_moneyAccount_vue_vue_type_template_id_016dc6ac__WEBPACK_IMPORTED_MODULE_0__.render),
/* harmony export */   "staticRenderFns": () => (/* reexport safe */ _node_modules_babel_loader_lib_index_js_clonedRuleSet_5_use_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ruleSet_1_rules_2_node_modules_vue_loader_lib_index_js_vue_loader_options_moneyAccount_vue_vue_type_template_id_016dc6ac__WEBPACK_IMPORTED_MODULE_0__.staticRenderFns)
/* harmony export */ });
/* harmony import */ var _node_modules_babel_loader_lib_index_js_clonedRuleSet_5_use_0_node_modules_vue_loader_lib_loaders_templateLoader_js_ruleSet_1_rules_2_node_modules_vue_loader_lib_index_js_vue_loader_options_moneyAccount_vue_vue_type_template_id_016dc6ac__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! -!../../../../../../node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!../../../../../../node_modules/vue-loader/lib/loaders/templateLoader.js??ruleSet[1].rules[2]!../../../../../../node_modules/vue-loader/lib/index.js??vue-loader-options!./moneyAccount.vue?vue&type=template&id=016dc6ac */ "./node_modules/babel-loader/lib/index.js??clonedRuleSet-5.use[0]!./node_modules/vue-loader/lib/loaders/templateLoader.js??ruleSet[1].rules[2]!./node_modules/vue-loader/lib/index.js??vue-loader-options!./resources/src/views/app/pages/settings/moneyAccount.vue?vue&type=template&id=016dc6ac");


/***/ })

}]);