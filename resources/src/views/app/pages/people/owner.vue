<template>
    <div class="main-content">
        <breadcumb :page="$t('Owner')" :folder="$t('Settings')" />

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
                :rows="Owners"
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
                        @click="New_Owner()"
                        type="button"
                        class="btn-sm btn btn-primary btn-icon m-1"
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
                        <b-button
                            variant="link"
                            class="p-0"
                            title="Edit"
                            v-b-tooltip.hover
                            @click.stop="Edit_Owner(props.row)"
                        >
                            <i class="i-Edit text-25 text-success"></i>
                        </b-button>
                        <b-button
                            variant="link"
                            class="p-0"
                            title="Delete"
                            v-b-tooltip.hover
                            @click.stop="Remove_Owner(props.row.id)"
                        >
                            <i class="i-Close-Window text-25 text-danger"></i>
                        </b-button>
                    </span>
                </template>
            </vue-good-table>
        </b-card>

        <!-- create owner -->
        <validation-observer ref="create_owner">
            <b-modal
                hide-footer
                size="lg"
                id="New_Owner"
                :title="editmode ? $t('Edit') : $t('Add')"
            >
                <b-form @submit.prevent="Submit_Owner">
                    <b-row>
                        <!--  Owner  name-->
                        <b-col md="12">
                            <validation-provider
                                ref="ownerNameProvider"
                                name="Owner Name"
                                :rules="{ required: true, min: 3 }"
                                v-slot="validationContext"
                            >
                                <b-form-group
                                    :label="$t('OwnerName') + ' ' + '*'"
                                >
                                    <b-form-input
                                        :placeholder="
                                            $t('Enter_Owner_name')
                                        "
                                        :state="
                                            getValidationState(
                                                validationContext
                                            )
                                        "
                                        aria-describedby="Name-feedback"
                                        label="Name"
                                        v-model="owner.name"
                                        @input="validationContext.validate"
                                    ></b-form-input>
                                    <b-form-invalid-feedback
                                        id="Name-feedback"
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
            Owners: [],
            owner:{},
            name:"",
            editmode: false,
            currentCurrencyIndex: 0,

          
        };
    },
    computed: {
        
        columns() {
            return [
                {
                    label: this.$t("OwnerName"),
                    field: "name",
                    tdClass: "text-left",
                    thClass: "text-left",
                },

                {
                    label: this.$t("Amount"),
                    field: "amount",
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
       
   
      
        //---- update Params Table
        updateParams(newProps) {
            this.serverParams = Object.assign({}, this.serverParams, newProps);
        },

        //---- Event Page Change
        onPageChange({ currentPage }) {
            if (this.serverParams.page !== currentPage) {
                this.updateParams({ page: currentPage });
                this.Get_Owners(currentPage);
            }
        },

        //---- Event Per Page Change
        onPerPageChange({ currentPerPage }) {
            if (this.limit !== currentPerPage) {
                this.limit = currentPerPage;
                this.updateParams({ page: 1, perPage: currentPerPage });
                this.Get_Owners(1);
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
            this.Get_Owners(this.serverParams.page);
        },

        //---- Event on Search
        onSearch(value) {
            this.search = value.searchTerm;
            this.Get_Owners(this.serverParams.page);
        },

        //---- Validation State Form
        getValidationState({ dirty, validated, valid = null }) {
            return dirty || validated ? valid : null;
        },

        //------------- Submit Validation Create & Edit Currency
        Submit_Owner() {
            this.$refs.create_owner.validate().then((success) => {
                if (!success) {
                    this.makeToast(
                        "danger",
                        this.$t("Please_fill_the_form_correctly"),
                        this.$t("Failed")
                    );
                } else {
                    if (!this.editmode) {
                        this.Create_Owner();
                    } else {
                        this.Update_Owner();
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
        New_Owner() {
            this.reset_Form();
            this.editmode = false;
            if (this.$refs.create_owner) {
                this.$refs.create_owner.reset();
            }
            this.$bvModal.show("New_Owner");
        },

     

        //------------------------------ Modal (Update Currency) -------------------------------\\
        Edit_Owner(owner) {
            console.log(owner);
            // this.Get_Owners(this.serverParams.page);
            this.reset_Form();
            this.owner = {
                id: owner.id || "",
                name: owner.name || ""
            };
            this.editmode = true;
            if (this.$refs.create_owner) {
                this.$refs.create_owner.reset();
            }

            this.$bvModal.show("New_Owner");
            this.$nextTick(() => {
                this.$refs.create_owner && this.$refs.create_owner.reset();
                this.$refs.ownerNameProvider &&
                    this.$refs.ownerNameProvider.validate(this.owner.name);
            });
        },

        //--------------------------Get ALL Owners ---------------------------\\

        Get_Owners(page) {
            // Start the progress bar.
            NProgress.start();
            NProgress.set(0.1);
            axios
                .get(
                    // "money_accounts")
                    "owner?page=" +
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


                    this.Owners = response.data.owners;

                 //   console.log(this.Owners, response.data.owners);
                 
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

        //----------------------------------Create new currency ----------------\\
        Create_Owner() {
            this.SubmitProcessing = true;
            axios
                .post("owner", {
                    name: this.owner.name,
                   
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_Owner");


                    this.makeToast(
                        "success",
                        this.$t("Create.TitleOwner"),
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
        Update_Owner() {
            this.SubmitProcessing = true;
            console.log(this.owner);
            axios
                .put("owner/" + this.owner.id, {
                    name: this.owner.name,
                    
                })
                .then((response) => {
                    this.SubmitProcessing = false;
                    Fire.$emit("Event_Owner");

                    this.makeToast(
                        "success",
                        this.$t("Update.TitleOwner"),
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
            this.owner={
                name: "",
            }
        },

        //--------------------------- Remove Money Account----------------\\
        Remove_Owner(id) {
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
                    axios.delete("owner/"+ id)
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleOwner"),
                                "success"
                            );

                            Fire.$emit("Delete_Owner");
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
                        .post("owner/delete/by_selection", {
                            selectedIds: this.selectedIds,
                        })
                        .then(() => {
                            this.$swal(
                                this.$t("Delete.Deleted"),
                                this.$t("Delete.TitleOwner"),
                                "success"
                            );

                            Fire.$emit("Delete_Owner");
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
        this.Get_Owners(1);

        Fire.$on("Event_Owner", () => {
            setTimeout(() => {
                this.Get_Owners(this.serverParams.page);
                this.$bvModal.hide("New_Owner");
            }, 500);
        });

        Fire.$on("Delete_Owner", () => {
            setTimeout(() => {
                this.Get_Owners(this.serverParams.page);
            }, 500);
        });
        
        Fire.$on("Event_MoneyExchange", () => {
            setTimeout(() => {
                this.Get_Owners(this.serverParams.page);
                this.$bvModal.hide("New_Exchange");
            }, 500);
        });
    },
};
</script>

