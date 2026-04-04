<template>
    <div class="main-content">
        <breadcumb :page="$t('OwnerPickup')" :folder="$t('Settings')" />

        <div
            v-if="isLoading"
            class="loading_page spinner spinner-primary mr-3"
        ></div>
        <b-card class="wrapper" v-if="!isLoading">
            <vue-good-table
                mode="remote"
                :columns="columns"
                :search-options="{
                    enabled: true,
                    placeholder: 'search table',
                }"
                :totalRows="totalRows"
                :rows="processedData"
                @on-page-change="onPageChange"
                @on-per-page-change="onPerPageChange"
                @on-sort-change="onSortChange"
                @on-search="onSearch"
                :select-options="{
                    enabled: true,
                    clearSelectionText: '',
                }"
                @on-selected-rows-change="selectionChanged"
                :pagination-options="{
                    enabled: true,
                    mode: 'records',
                    nextLabel: 'next',
                    prevLabel: 'prev',
                }"
                styleClass="table-hover tableOne vgt-table"
            >
                <template v-slot:selected-row-actions>
                <div>
                    <button
                        class="btn btn-danger btn-sm"
                        @click="delete_by_selected()"
                    >
                        {{ $t("Del") }}
                    </button>
                </div>
                </template>
                <template v-slot:table-actions>
                <div class="mt-2 mb-3">
                   

                    <b-button
                        type="button"
                        class="btn-sm btn btn-primary btn-icon m-1"
                        @click="New_OwnerPickup()"
                    >
                        <span class="ul-btn__icon">
                            <i class="i-Add"></i>
                        </span>
                        <span class="ul-btn__text ml-1">{{ $t("Add") }}</span>
                    </b-button>
                </div>
                </template>

                <template v-slot:table-row="props">
                    <span v-if="props.column.field == 'actions'">
                        <a
                            @click="Edit_OwnerPickup(props.row)"
                            title="Edit"
                            v-b-tooltip.hover
                        >
                            <i class="i-Edit text-25 text-success"></i>
                        </a>
                        <a
                            title="Delete"
                            v-b-tooltip.hover
                            @click="Remove_OwnerPickup(props.row.id)"
                        >
                            <i class="i-Close-Window text-25 text-danger"></i>
                        </a>
                    </span>
                </template>
            </vue-good-table>
        </b-card>


        <!-- owner pick up modal -->
        <validation-observer ref="create_account">
            <b-modal
                hide-footer
                size="lg"
                id="New_OwnerPickup"
                :title="editmode ? $t('Edit') : $t('Add')"
            >
                <b-form @submit.prevent="Submit_OwnerPickup">
                    <b-row>
                        <!--  OwnerPickup  name-->
                        <b-col md="12">
                            <validation-provider
                                ref="ownerPickupOwnerProvider"
                                name="Owner"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('Owner') + ' ' + '*'"
                                >
                                    <!-- :reduce="label => label.value" -->
                                    <v-select
                                        :placeholder="$t('Choose_Owners')"
                                        v-model="OwnerPickup.owner_id"
                                        :options="
                                            Owners.map((owner) => ({
                                                label: owner.name,
                                                value: owner.id,
                                            }))
                                        "
                                        :reduce="(owner) => owner.value"
                                        :class="{'is-invalid': !!validationContext.errors.length}"
                                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                                        aria-describedby="owner-feedback"
                                        @input="validationContext.validate"
                                        ></v-select>
                                        <!-- @input="" -->
                                        <b-form-invalid-feedback
                                        id="owner-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- account -->
                        <b-col md="6">
                            <!-- <b-col md="6"> -->
                            <validation-provider
                                ref="ownerPickupAmountProvider"
                                name="Amount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <!-- currencies[account.currency ?? 0].code -->
                                <b-form-group :label="$t('Amount') + ' ' + '*'">
                                    <b-input-group
                                        :append="OwnerPickup.currency
                                        "
                                    >
                                    <!-- moneyAccounts[OwnerPickup.account_id].currency -->
                                    <!-- currencies[currentCurrencyIndex]
                                        .code -->
                                        <b-form-input
                                            :placeholder="$t('Enter_Amount')"
                                            :state="
                                                getValidationState(
                                                    validationContext
                                                )
                                            "
                                            aria-describedby="amount-feedback"
                                            label="Amount"
                                            v-model="OwnerPickup.amount"
                                            @input="validationContext.validate"
                                        ></b-form-input>
                                    </b-input-group>
                                    <b-form-invalid-feedback
                                        id="amount-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <!-- v-model="" -->
                        <!-- class="mr-2" -->
                        <b-col md="6">
                            <validation-provider
                                ref="ownerPickupAccountProvider"
                                name="MoneyAccount"
                                :rules="{ required: true }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('MoneyAccount') + ' ' + '*'"
                                >
                                    <!-- :reduce="label => label.value" -->
                                    <v-select
                                    
                                    v-model="OwnerPickup.account_id"
                                    :options="
                                            moneyAccounts.map((accountObj) => ({
                                                label: accountObj.name,
                                                value: accountObj.id,
                                            }))
                                            "
                                        :reduce="(accountObj) => accountObj.value"
                                        :class="{'is-invalid': !!validationContext.errors.length}"
                                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                                        @input="(val) => { handleChangeAccount(val); validationContext.validate(val); }"
                                        :placeholder="$t('Choose_MoneyAccount')"
                                        aria-describedby="money-account-feedback"
                                    ></v-select>
                                    <b-form-invalid-feedback
                                        id="money-account-feedback"
                                        >{{
                                            validationContext.errors[0]
                                        }}</b-form-invalid-feedback
                                    >
                                </b-form-group>
                            </validation-provider>
                        </b-col>

                        <b-col md="12" class="mt-3">
                            <b-button
                                variant="primary"
                                type="submit"
                                :disabled="SubmitProcessing"
                                >{{ $t("submit") }}</b-button
                            >
                            <div v-once class="typo__p" v-if="SubmitProcessing">
                                <div
                                    class="spinner sm spinner-primary mt-3"
                                ></div>
                            </div>
                        </b-col>
                    </b-row>
                </b-form>
            </b-modal>
        </validation-observer>

     
    </div>
</template>

<script>
import NProgress from "nprogress";

export default {
    metaInfo: {
        title: "Currency",
    },
    data() {
        return {
            isLoading: true,
            SubmitProcessing: false,
            serverParams: {
                columnFilters: {},
                sort: {
                    field: "id",
                    type: "desc",
                },
                page: 1,
                perPage: 10,
            },
            selectedIds: [],
            totalRows: "",

            currencies: [],
            search: "",
            limit: "10",
            ownerPickups: [],
            Owners: [],
            moneyAccounts: [],
            editmode: false,
            currentCurrencyIndex: 0,

            OwnerPickup: {
                id:"",
                owner_id: "",
                amount: "",
                account_id: '',
                currency:"USD"
            },

           
        };
    },
    computed: {
        processedData() {
            return this.ownerPickups.map((row) => ({
                ...row,
                accountNameWithCurrency: `${row.account_name}  (${row.currency})`,
                amountWithCurrency: `${row.amount}  (${row.currency})`,
            }));
        },
        columns() {
            return [
                {
                    label: this.$t("OwnerName"),
                    field: "owner_name",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("Amount"),
                    field: "amountWithCurrency",
                    tdClass: "text-left",
                    thClass: "text-left",
                },
                {
                    label: this.$t("moneyAccount"),
                    field: "accountNameWithCurrency",
                    tdClass: "text-left",
                    thClass: "text-left",
                },

             
                {
                    label: this.$t("Action"),
                    field: "actions",
                    html: true,
                    tdClass: "text-right",
                    thClass: "text-right",
                    sortable: false,
                },
            ];
        },
    },

    methods: {
        normalizeLookupList(payload, candidateKeys = []) {
            const unwrap = (value) => {
                if (Array.isArray(value)) {
                    return value;
                }

                if (!value || typeof value !== "object") {
                    return null;
                }

                if (Array.isArray(value.data)) {
                    return value.data;
                }

                if (Array.isArray(value.items)) {
                    return value.items;
                }

                if (Array.isArray(value.results)) {
                    return value.results;
                }

                if (Array.isArray(value.rows)) {
                    return value.rows;
                }

                return null;
            };

            const direct = unwrap(payload);
            if (direct) {
                return direct;
            }

            if (!payload || typeof payload !== "object") {
                return [];
            }

            for (const key of candidateKeys) {
                const found = unwrap(payload[key]);
                if (found) {
                    return found;
                }
            }

            if (payload.data && typeof payload.data === "object") {
                const nestedDirect = unwrap(payload.data);
                if (nestedDirect) {
                    return nestedDirect;
                }

                for (const key of candidateKeys) {
                    const found = unwrap(payload.data[key]);
                    if (found) {
                        return found;
                    }
                }
            }

            return [];
        },

        normalizeSelectValue(value) {
            if (value && typeof value === "object") {
                if (Object.prototype.hasOwnProperty.call(value, "value")) {
                    return value.value;
                }

                if (Object.prototype.hasOwnProperty.call(value, "id")) {
                    return value.id;
                }
            }

            return value;
        },

        normalizeOwnerOptions(owners) {
            return owners
                .map((owner) => {
                    const attributes =
                        owner && owner.attributes && typeof owner.attributes === "object"
                            ? owner.attributes
                            : {};
                    const ownerId =
                        owner && owner.id !== undefined
                            ? owner.id
                            : owner && owner.ID !== undefined
                            ? owner.ID
                            : owner && owner.Id !== undefined
                            ? owner.Id
                            : attributes.id !== undefined
                            ? attributes.id
                            : "";
                    const ownerName =
                        owner && owner.name !== undefined
                            ? owner.name
                            : owner && owner.Name !== undefined
                            ? owner.Name
                            : attributes.name !== undefined
                            ? attributes.name
                            : "";

                    return {
                        id: ownerId,
                        name: String(ownerName),
                    };
                })
                .filter((owner) => owner.id !== "" && owner.name.trim() !== "");
        },

        normalizeMoneyAccountOptions(accounts) {
            return accounts
                .map((account) => {
                    const attributes =
                        account &&
                        account.attributes &&
                        typeof account.attributes === "object"
                            ? account.attributes
                            : {};
                    const accountId =
                        account && account.id !== undefined
                            ? account.id
                            : account && account.ID !== undefined
                            ? account.ID
                            : account && account.Id !== undefined
                            ? account.Id
                            : attributes.id !== undefined
                            ? attributes.id
                            : "";
                    const accountName =
                        account && account.name !== undefined
                            ? account.name
                            : account && account.Name !== undefined
                            ? account.Name
                            : account && account.account_name !== undefined
                            ? account.account_name
                            : attributes.name !== undefined
                            ? attributes.name
                            : "";
                    const accountCurrency =
                        account && account.currency !== undefined
                            ? account.currency
                            : account && account.code !== undefined
                            ? account.code
                            : account && account.currency_code !== undefined
                            ? account.currency_code
                            : attributes.currency !== undefined
                            ? attributes.currency
                            : attributes.code !== undefined
                            ? attributes.code
                            : "";

                    return {
                        ...account,
                        id: accountId,
                        name: String(accountName),
                        currency: String(accountCurrency),
                    };
                })
                .filter((account) => account.id !== "" && account.name.trim() !== "");
        },

        handleChangeAccount(index) {
            const selectedId = this.normalizeSelectValue(index);
            const selectedAccount = this.moneyAccounts.find(
                (account) => String(account.id) === String(selectedId)
            );
            this.OwnerPickup.account_id = selectedId || "";
            this.OwnerPickup.currency = selectedAccount
                ? selectedAccount.currency || "USD"
                : "USD";
        },
        // handleChangefromAccount(account) {
        //     let OwnerPickupId = account;
        //    this.fromAccount.currency= this.ownerPickups.filter(account=>account.id ===OwnerPickupId)[0].currency;
        //    console.log(this.fromAccount)
        // },

        // handleChangeAccountTwo(account) {
        //     const OwnerPickupId = account;
        //    this.accountTwo.currency= this.ownerPickups.filter(account=>account.id ===OwnerPickupId)[0].currency;
        //    console.log(this.accountTwo)
        // },
        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_OwnerPickup(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_OwnerPickup(1);
            }
        },

        //---- Event Select Rows
        selectionChanged({ selectedRows }) {
            this.selectedIds = [];
            selectedRows.forEach((row, index) => {
                this.selectedIds.push(row.id);
            });
        },

        //---- Event on SortChange
        onSortChange(params) {
            this.updateParams({
                sort: {
                    type: params[0].type,
                    field: params[0].field,
                },
            });
            this.Get_OwnerPickup(this.serverParams.page);
        },

        //---- Event on Search
        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_OwnerPickup(this.serverParams.page);
        },

        //---- Validation State Form
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        //------------- Submit Validation Create & Edit Currency
        Submit_OwnerPickup() {
            this.$refs.create_account.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    if (!this.editmode) {
                        this.Create_OwnerPickup();
                    } else {
                        this.Update_OwnerPickup();
                    }
                }
            });
        },

     

        //------ Toast
        makeToast(variant, msg, title) {
            this.$root.$bvToast.toast(msg, {
                title: title,
                variant: variant,
                solid: true,
            });
        },

        //------------------------------ Modal (create Currency) -------------------------------\\
        New_OwnerPickup() {
            this.reset_Form();
            this.editmode = false;
            if (this.$refs.create_account) {
                this.$refs.create_account.reset();
            }
            this.$bvModal.show("New_OwnerPickup");
        },

        // ----------------------------- Modal (Create Exchanges) -----------------------------\\
      

        //------------------------------ Modal (Update Currency) -------------------------------\\
        Edit_OwnerPickup(account) {
            this.reset_Form();
            this.OwnerPickup = {
                id: account.id || "",
                owner_id: account.owner_id || "",
                amount: account.amount || "",
                account_id: this.normalizeSelectValue(
                    account.money_account_id || account.account_id || ""
                ),
                currency: account.currency || "USD",
            };
            if (this.OwnerPickup.account_id) {
                this.handleChangeAccount(this.OwnerPickup.account_id);
            }
            this.editmode = true;
            if (this.$refs.create_account) {
                this.$refs.create_account.reset();
            }

            this.$bvModal.show("New_OwnerPickup");
            this.$nextTick(() => {
                this.$refs.create_account && this.$refs.create_account.reset();
                this.$refs.ownerPickupOwnerProvider &&
                    this.$refs.ownerPickupOwnerProvider.validate(
                        this.OwnerPickup.owner_id
                    );
                this.$refs.ownerPickupAmountProvider &&
                    this.$refs.ownerPickupAmountProvider.validate(
                        this.OwnerPickup.amount
                    );
                this.$refs.ownerPickupAccountProvider &&
                    this.$refs.ownerPickupAccountProvider.validate(
                        this.OwnerPickup.account_id
                    );
            });
        },

        //--------------------------Get ALL ownerPickups ---------------------------\\

        Get_OwnerPickup(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    // "ownerPickup")
                    "ownerPickup?page=" +
                        page +
                        "&SortField=" +
                        this.serverParams.sort.field +
                        "&SortType=" +
                        this.serverParams.sort.type +
                        "&search=" +
                        this.search +
                        "&limit=" +
                        this.limit
                )
                .then((response) => {
                    const data = response && response.data ? response.data : {};
                    const ownerPickups = this.normalizeLookupList(data, [
                        "OwnerPickups",
                        "ownerPickups",
                        "owner_pickups",
                    ]);
                    const owners = this.normalizeLookupList(data, [
                        "Owners",
                        "owners",
                        "owner",
                    ]);
                    const moneyAccounts = this.normalizeLookupList(data, [
                        "moneyAccounts",
                        "money_accounts",
                        "MoneyAccounts",
                        "accounts",
                        "Accounts",
                    ]);

                    this.ownerPickups = ownerPickups;
                    this.Owners = this.normalizeOwnerOptions(owners);
                    this.moneyAccounts =
                        this.normalizeMoneyAccountOptions(moneyAccounts);
                    this.totalRows =
                        data && data.totalRows !== undefined
                            ? data.totalRows
                            : ownerPickups.length;
                    this.currentCurrencyIndex = 0;

                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    this.isLoading = false;
                })
                .catch((response) => {
                    // Complete the animation of theprogress bar.
                    NProgress.done();
                    setTimeout(() => {
                        this.isLoading = false;
                    }, 500);
                });
        },

        //----------------------------------Create OwnerPickup ----------------\\
       Create_OwnerPickup() {
            this.SubmitProcessing = true;
            axios
                .post("ownerPickup", {
                    'owner_id' : this.OwnerPickup.owner_id,
                    'amount': this.OwnerPickup.amount,
                    'money_account_id' : this.OwnerPickup.account_id
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_OwnerPickup");


                    this.makeToast(
                        "success",
                        this.$t("Create.TitleOwnerPickup"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;

                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        //---------------------------------- Update Currency ----------------\\
        Update_OwnerPickup() {
            this.SubmitProcessing = true;
            // console.log();
            axios
                .put("ownerPickup/" + this.OwnerPickup.id, {
                    'owner_id' : this.OwnerPickup.owner_id,
                    'amount': this.OwnerPickup.amount,
                    'money_account_id' : this.OwnerPickup.account_id,
                    updateMode: this.editmode,
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_OwnerPickup");

                    this.makeToast(
                        "success",
                        this.$t("Update.TitleOwnerPickup"),
                        this.$t("Success")
                    );
                })
                .catch((error) => {
                    this.SubmitProcessing = false;
                    this.makeToast(
                        "danger",
                        this.$t("InvalidData"),
                        this.$t("Failed")
                    );
                });
        },

        //--------------------------- reset Form ----------------\\

        reset_Form() {
            this.OwnerPickup = {
                id: "",
                owner_id: "",
                amount: "",
                account_id: "",
                currency: "USD",
            };
        },

        //--------------------------- Remove Money Account----------------\\
        Remove_OwnerPickup(id) {
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    axios
                        .delete("ownerPickup/" + id)
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleOwnerPickup"),
                                "success"
                            );

                            Fire.$emit("Delete_OwnerPickup");
                        })
                        .catch(() => {
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });
        },

        //---- Delete currency by selection

        delete_by_selected() {
            this.$swal({
                title: this.$t("Delete.Title"),
                text: this.$t("Delete.Text"),
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#3085d6",
                cancelButtonColor: "#d33",
                cancelButtonText: this.$t("Delete.cancelButtonText"),
                confirmButtonText: this.$t("Delete.confirmButtonText"),
            }).then((result) => {
                if (result.value) {
                    // Start the progress bar.
                    NProgress.start();
                    NProgress.set(0.1);
                    axios

                        .post("ownerPickup/delete/by_selection", {
                            selectedIds: this.selectedIds,
                        })
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleOwnerPickup"),
                                "success"
                            );

                            Fire.$emit("Delete_OwnerPickup");
                        })
                        .catch(() => {
                            // Complete the animation of theprogress bar.
                            setTimeout(() => NProgress.done(), 500);
                            this.$swal(
                                this.$t("Delete.Failed"),
                                this.$t("Delete.Therewassomethingwronge"),
                                "warning"
                            );
                        });
                }
            });
        },
    }, //end Methods

    //----------------------------- Created function-------------------

    created: function () {
        this.Get_OwnerPickup(1);

        Fire.$on("Event_OwnerPickup", () => {
            setTimeout(() => {
                this.Get_OwnerPickup(this.serverParams.page);
                this.$bvModal.hide("New_OwnerPickup");
            }, 500);
        });

        Fire.$on("Delete_OwnerPickup", () => {
            setTimeout(() => {
                this.Get_OwnerPickup(this.serverParams.page);
            }, 500);
        });
        
        Fire.$on("Event_MoneyExchange", () => {
            setTimeout(() => {
                this.Get_OwnerPickup(this.serverParams.page);
                this.$bvModal.hide("New_Exchange");
            }, 500);
        });
    },
};
</script>

