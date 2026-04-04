<template>
  <div class="main-content">
    <breadcumb :page="$t('Attendances')" :folder="$t('hrm')"/>

    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
    <b-card class="wrapper" v-if="!isLoading">
      <vue-good-table
        mode="remote"
        :columns="columns"
        :totalRows="totalRows"
        :rows="attendances"
        @on-page-change="onPageChange"
        @on-per-page-change="onPerPageChange"
        @on-sort-change="onSortChange"
        @on-search="onSearch"
        :search-options="{
        enabled: true,
        placeholder: $t('Search_this_table'),  
      }"
        :select-options="{ 
          enabled: true ,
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
          <button class="btn btn-danger btn-sm" @click="delete_by_selected()">{{$t('Del')}}</button>
        </div>
        </template>
        <template v-slot:table-actions>
        <div class="mt-2 mb-3">
          <b-button
            @click="New_attendance()"
            type="button"
            class="btn-sm btn btn-primary btn-icon m-1"
          >
            <span class="ul-btn__icon">
              <i class="i-Add"></i>
            </span>
            <span class="ul-btn__text ml-1">{{$t('Add')}}</span>
          </b-button>
        </div>
        </template>

        <template v-slot:table-row="props">
          <span v-if="props.column.field == 'actions'">
            <a @click="Edit_Attendance(props.row)" class="cursor-pointer" title="Edit" v-b-tooltip.hover>
              <i class="i-Edit text-25 text-success"></i>
            </a>
            <a title="Delete" v-b-tooltip.hover class="cursor-pointer" @click="Remove_Attendance(props.row.id)">
              <i class="i-Close-Window text-25 text-danger"></i>
            </a>
          </span>
        </template>
      </vue-good-table>
    </b-card>

    <validation-observer ref="Create_Attendance">
      <b-modal hide-footer size="md" id="Modal_attendance" :title="editmode?$t('Edit'):$t('Add')">
        <b-form @submit.prevent="Submit_Attendance">
          <b-row>
           <!-- Company -->
                 <b-col md="12">
                  <validation-provider ref="attendanceCompanyProvider" name="Company" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Company') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="attendance.company_id"
                        class="required"
                        required
                        @input="(val) => { Selected_Company(val); validationContext.validate(val); }"
                        :placeholder="$t('Choose_Company')"
                        :reduce="label => label.value"
                        :options="companies.map(companies => ({label: companies.name, value: companies.id}))"
                      />
                      <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                  <!-- Employee -->
                 <b-col md="12">
                  <validation-provider ref="attendanceEmployeeProvider" name="Employee" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Employee') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="attendance.employee_id"
                        class="required"
                        required
                        @input="(val) => { Selected_Employee(val); validationContext.validate(val); }"
                        :placeholder="$t('Choose_Employee')"
                        :reduce="label => label.value"
                        :options="employeeOptions"
                      />
                      <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                  <!-- Date  -->
                 <b-col md="12">
                   <validation-provider ref="attendanceDateProvider" name="Date" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('date') + ' ' + '*'">
                      <Datepicker  id="date" name="date" :placeholder="$t('Enter_Attendance_date')" v-model="attendance.date" 
                          :input-class="validationContext.errors.length ? 'form-control back_important is-invalid' : 'form-control back_important'"
                          calendar-class="vdp-datepicker--modal"
                          format="yyyy-MM-dd"
                          @input="validationContext.validate"
                          @closed="attendance.date=formatDate(attendance.date)">
                      </Datepicker>
                     <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                 <!-- Time_In  -->
               <b-col md="12">
                 <validation-provider ref="attendanceTimeInProvider" name="Time_In" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Time_In') + ' ' + '*'">
                      <b-form-input
                        type="time"
                        v-model="attendance.clock_in"
                        :state="getValidationState(validationContext)"
                        :placeholder="$t('Time_In')"
                        name="clock_in"
                        id="clock_in"
                        @input="validationContext.validate"
                      ></b-form-input>
                     <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                   <!-- Time_In  -->
               <b-col md="12">
                 <validation-provider ref="attendanceTimeOutProvider" name="Time_Out" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Time_Out') + ' ' + '*'">
                      <b-form-input
                        type="time"
                        v-model="attendance.clock_out"
                        :state="getValidationState(validationContext)"
                        :placeholder="$t('Time_Out')"
                        name="clock_out"
                        id="clock_out"
                        @input="validationContext.validate"
                      ></b-form-input>
                     <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

            <b-col md="12" class="mt-3">
                <b-button variant="primary" type="submit"  :disabled="SubmitProcessing">{{$t('submit')}}</b-button>
                  <div v-once class="typo__p" v-if="SubmitProcessing">
                    <div class="spinner sm spinner-primary mt-3"></div>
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
import Datepicker from 'vuejs-datepicker';

export default {
  metaInfo: {
    title: "Attendance"
  },
 
  data() {
    return {
      isLoading: true,
      SubmitProcessing:false,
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
      search: "",
      limit: "10",
      editmode: false,
      employees:[],
      allEmployees:[],
      companies:[],
      attendances: [], 
      attendance: {
          company_id: "",
          employee_id: "",
          date:"",
          clock_in:"",
          clock_out:"",
      }, 

      office_shift: {
          name: "",
          company_id:"",
          monday_in:"",
          monday_out:"",
          tuesday_in:"",
          tuesday_out:"",
          wednesday_in:"",
          wednesday_out:"",
          thursday_in:"",
          thursday_out:"",
          friday_in:"",
          friday_out:"",
          saturday_in:"",
          saturday_out:"",
          sunday_in:"",
          sunday_out:"",
      }, 
    };
  },

  computed: {
    columns() {
      return [
        {
          label: this.$t("Employee"),
          field: "employee_username",
          tdClass: "text-left",
          thClass: "text-left"
        },
        {
          label: this.$t("Company"),
          field: "company_name",
          tdClass: "text-left",
          thClass: "text-left"
        },
        {
          label: this.$t("date"),
          field: "date",
          tdClass: "text-left",
          thClass: "text-left"
        },
        {
          label: this.$t("Time_In"),
          field: "clock_in",
          tdClass: "text-left",
          thClass: "text-left"
        },
         {
          label: this.$t("Time_Out"),
          field: "clock_out",
          tdClass: "text-left",
          thClass: "text-left"
        },
         {
          label: this.$t("Work_Duration"),
          field: "total_work",
          tdClass: "text-left",
          thClass: "text-left"
        },
        {
          label: this.$t("Action"),
          field: "actions",
          html: true,
          tdClass: "text-right",
          thClass: "text-right",
          sortable: false
        }
      ];
    },
    employeeOptions() {
      const source =
        Array.isArray(this.employees) && this.employees.length > 0
          ? this.employees
          : this.allEmployees;

      return source.map((employee) => ({
        label:
          employee.username ||
          [employee.firstname, employee.lastname].filter(Boolean).join(" "),
        value: employee.id,
      }));
    }
  },
  watch: {
    "attendance.company_id"(value) {
      const companyId = this.normalizeSelectValue(value);
      if (companyId === null || companyId === undefined || companyId === "") {
        this.employees = [];
        this.attendance.employee_id = "";
        return;
      }

      if (Array.isArray(this.allEmployees) && this.allEmployees.length > 0) {
        const filteredEmployees = this.allEmployees.filter(
          (employee) => String(employee.company_id) === String(companyId)
        );
        this.employees = filteredEmployees.length > 0 ? filteredEmployees : this.allEmployees;
        return;
      }

      this.Get_employees_by_company(companyId);
    }
  },
  components: {
    Datepicker,
  },
  methods: {
    normalizeSelectValue(value) {
      if (
        value &&
        typeof value === "object" &&
        Object.prototype.hasOwnProperty.call(value, "value")
      ) {
        return value.value;
      }
      return value;
    },

    //---- update Params Table
    updateParams(newProps) {
      this.serverParams = Object.assign({}, this.serverParams, newProps);
    },

    //---- Event Page Change
    onPageChange({ currentPage }) {
      if (this.serverParams.page !== currentPage) {
        this.updateParams({ page: currentPage });
        this.Get_Attendances(currentPage);
      }
    },

    //---- Event Per Page Change
    onPerPageChange({ currentPerPage }) {
      if (this.limit !== currentPerPage) {
        this.limit = currentPerPage;
        this.updateParams({ page: 1, perPage: currentPerPage });
        this.Get_Attendances(1);
      }
    },

    //---- Event Select Rows
    selectionChanged({ selectedRows }) {
      this.selectedIds = [];
      selectedRows.forEach((row, index) => {
        this.selectedIds.push(row.id);
      });
    },

     formatDate(d){
      if (!d) {
        return "";
      }
      if (typeof d === "string") {
        return d;
      }
      if (typeof d === "number") {
        d = new Date(d);
      }
      if (!(d instanceof Date) || Number.isNaN(d.getTime())) {
        return "";
      }
      var m1 = d.getMonth()+1;
      var m2 = m1 < 10 ? '0' + m1 : m1;
      var d1 = d.getDate();
      var d2 = d1 < 10 ? '0' + d1 : d1;
      return [d.getFullYear(), m2, d2].join('-');
    },

    //---- Event Sort Change

    onSortChange(params) {
      let field = "";
      if (params[0].field == "company_name") {
        field = "company_id";
      }else if (params[0].field == "employee_username") {
        field = "employee_id";
      }else {
        field = params[0].field;
      }
      this.updateParams({
        sort: {
          type: params[0].type,
          field: params[0].field
        }
      });
      this.Get_Attendances(this.serverParams.page);
    },

    //---- Event Search
    onSearch(value) {
      this.search = value.searchTerm;
      this.Get_Attendances(this.serverParams.page);
    },

    //---- Validation State Form
    getValidationState({ dirty, validated, valid = null }) {
      return dirty || validated ? valid : null;
    },

    //------------- Submit Validation Create & Edit attendance
    Submit_Attendance() {
      this.$refs.Create_Attendance.validate().then(success => {
        if (!success) {
          this.makeToast(
            "danger",
            this.$t("Please_fill_the_form_correctly"),
            this.$t("Failed")
          );
        } else {
          if (!this.editmode) {
            this.Create_Attendance();
          } else {
            this.Update_Attendance();
          }
        }
      });
    },

    //------ Toast
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },


     //------------------------------ Show Modal (Create attendance) -------------------------------\\
      New_attendance() {
        this.reset_Form();
        this.editmode = false;
        this.Get_all_companies();
        if (this.$refs.Create_Attendance) {
          this.$refs.Create_Attendance.reset();
        }
        this.$bvModal.show("Modal_attendance");
    },

    //------------------------------ Show Modal (Update attendance) -------------------------------\\
    Edit_Attendance(attendance) {
        this.editmode = true;
        this.reset_Form();
        this.Get_all_companies();
        this.Get_employees_by_company(attendance.company_id);
        this.attendance = {
          id: attendance.id || "",
          company_id: attendance.company_id || "",
          employee_id: attendance.employee_id || "",
          date: attendance.date || "",
          clock_in: attendance.clock_in || "",
          clock_out: attendance.clock_out || "",
        };
        if (this.$refs.Create_Attendance) {
          this.$refs.Create_Attendance.reset();
        }
        this.$bvModal.show("Modal_attendance");
        this.$nextTick(() => {
          this.$refs.Create_Attendance && this.$refs.Create_Attendance.reset();
          this.$refs.attendanceCompanyProvider &&
            this.$refs.attendanceCompanyProvider.validate(
              this.attendance.company_id
            );
          this.$refs.attendanceEmployeeProvider &&
            this.$refs.attendanceEmployeeProvider.validate(
              this.attendance.employee_id
            );
          this.$refs.attendanceDateProvider &&
            this.$refs.attendanceDateProvider.validate(this.attendance.date);
          this.$refs.attendanceTimeInProvider &&
            this.$refs.attendanceTimeInProvider.validate(
              this.attendance.clock_in
            );
          this.$refs.attendanceTimeOutProvider &&
            this.$refs.attendanceTimeOutProvider.validate(
              this.attendance.clock_out
            );
        });
    },

    Selected_Company(value) {
        const companyId = this.normalizeSelectValue(value);
        if (companyId === null || companyId === undefined || companyId === "") {
            this.attendance.company_id = "";
            this.employees = [];
            this.attendance.employee_id = "";
            return;
        }
        this.attendance.company_id = companyId;
        this.employees = [];
        this.attendance.employee_id = "";
    },

    Selected_Employee(value) {
        if (value === null) {
            this.attendance.employee_id = "";
        }
    },

      //---------------------- Get_employees_by_company ------------------------------\\
      
      async Get_employees_by_company(value) {
          const companyId = this.normalizeSelectValue(value);
          if (companyId === null || companyId === undefined || companyId === "") {
            this.employees = [];
            return;
          }
          const endpoints = [
            "core/get_employees_by_company?id=" + encodeURIComponent(companyId),
            "/core/get_employees_by_company?id=" + encodeURIComponent(companyId),
            "core/get_employees_by_company?company_id=" + encodeURIComponent(companyId),
            "/core/get_employees_by_company?company_id=" + encodeURIComponent(companyId),
            "/employees?limit=-1&SortField=id&SortType=desc&page=1&company_id=" + encodeURIComponent(companyId),
          ];

          for (const endpoint of endpoints) {
            try {
              const response = await axios.get(endpoint);
              const data = response && response.data ? response.data : [];
              if (Array.isArray(data) && data.length > 0) {
                this.employees = data.map((employee) => ({
                  id: employee.id,
                  username:
                    employee.username ||
                    [employee.firstname, employee.lastname].filter(Boolean).join(" "),
                }));
                return;
              }
              if (data && Array.isArray(data.employees) && data.employees.length > 0) {
                this.employees = data.employees.map((employee) => ({
                  id: employee.id,
                  username:
                    employee.username ||
                    [employee.firstname, employee.lastname].filter(Boolean).join(" "),
                }));
                return;
              }
            } catch (error) {
              // Try fallback endpoint.
            }
          }

          this.employees = [];
      },

       //---------------------- Get all companies  ------------------------------\\
        Get_all_companies() {
          const endpoints = ["attendances/create", "get_all_company"];
          this.companies = [];
          this.allEmployees = [];

          const loadCompanies = async () => {
            for (const endpoint of endpoints) {
              try {
                const response = await axios.get(endpoint);
                const data = response && response.data ? response.data : [];
                if (data && Array.isArray(data.employees) && data.employees.length > 0) {
                  this.allEmployees = data.employees.map((employee) => ({
                    id: employee.id,
                    username:
                      employee.username ||
                      [employee.firstname, employee.lastname].filter(Boolean).join(" "),
                    company_id: employee.company_id,
                  }));
                }
                const companies = Array.isArray(data)
                  ? data
                  : Array.isArray(data.companies)
                  ? data.companies
                  : [];
                if (companies.length > 0) {
                  this.companies = companies;
                  return;
                }
              } catch (error) {
                // Try fallback endpoint.
              }
            }
          };

          loadCompanies();
      },


    //--------------------------Get ALL attendances ---------------------------\\

    Get_Attendances(page) {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      axios
        .get(
          "attendances?page=" +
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
        .then(response => {
          this.totalRows = response.data.totalRows;
          this.attendances = response.data.attendances;

          // Complete the animation of theprogress bar.
          NProgress.done();
          this.isLoading = false;
        })
        .catch(response => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
        });
    },

    //------------------------------- Create attendance ------------------------\\
    Create_Attendance() {
      
      this.SubmitProcessing = true;
      axios
        .post("attendances", {
          company_id: this.attendance.company_id,
          employee_id: this.attendance.employee_id,
          date: this.attendance.date,
          clock_in: this.attendance.clock_in,
          clock_out: this.attendance.clock_out,
          
        })
        .then(response => {
          this.SubmitProcessing = false;
          Fire.$emit("Event_Attendance");
          this.makeToast(
            "success",
            this.$t("Created_in_successfully"),
            this.$t("Success")
          );
        })
        .catch(error => {
          this.SubmitProcessing = false;
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        });
    },

    //------------------------------- Update attendance ------------------------\\
    Update_Attendance() {
      this.SubmitProcessing = true;
      axios
        .put("attendances/" + this.attendance.id, {
          company_id: this.attendance.company_id,
          employee_id: this.attendance.employee_id,
          date: this.attendance.date,
          clock_in: this.attendance.clock_in,
          clock_out: this.attendance.clock_out,
        })
        .then(response => {
          this.SubmitProcessing = false;
          Fire.$emit("Event_Attendance");

          this.makeToast(
            "success",
            this.$t("Updated_in_successfully"),
            this.$t("Success")
          );
        })
        .catch(error => {
          this.SubmitProcessing = false;
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        });
    },

    //------------------------------- reset Form ------------------------\\
    reset_Form() {
      this.attendance = {
          company_id: "",
          employee_id: "",
          date:"",
          clock_in:"",
          clock_out:"",
      };
    },

    //------------------------------- Delete attendance ------------------------\\
    Remove_Attendance(id) {
      this.$swal({
        title: this.$t("Delete.Title"),
        text: this.$t("Delete.Text"),
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: this.$t("Delete.cancelButtonText"),
        confirmButtonText: this.$t("Delete.confirmButtonText")
      }).then(result => {
        if (result.value) {
          axios
            .delete("attendances/" + id)
            .then(() => {
              this.$swal(
                this.$t("Delete.Deleted"),
                this.$t("Deleted_in_successfully"),
                "success"
              );

              Fire.$emit("Delete_Attendance");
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

    //---- Delete attendance by selection

    delete_by_selected() {
      this.$swal({
        title: this.$t("Delete.Title"),
        text: this.$t("Delete.Text"),
        type: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        cancelButtonText: this.$t("Delete.cancelButtonText"),
        confirmButtonText: this.$t("Delete.confirmButtonText")
      }).then(result => {
        if (result.value) {
          // Start the progress bar.
          NProgress.start();
          NProgress.set(0.1);
          axios
            .post("attendances/delete/by_selection", {
              selectedIds: this.selectedIds
            })
            .then(() => {
              this.$swal(
                this.$t("Delete.Deleted"),
                this.$t("Deleted_in_successfully"),
                "success"
              );

              Fire.$emit("Delete_Attendance");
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
    }
  },

  //----------------------------- Created function-------------------\\

  created: function() {
    this.Get_Attendances(1);

    Fire.$on("Event_Attendance", () => {
      setTimeout(() => {
        this.Get_Attendances(this.serverParams.page);
        this.$bvModal.hide("Modal_attendance");
      }, 500);
    });

    Fire.$on("Delete_Attendance", () => {
      setTimeout(() => {
        this.Get_Attendances(this.serverParams.page);
      }, 500);
    });
  }
};
</script>

