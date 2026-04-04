<template>
  <div class="main-content">
    <breadcumb :page="$t('Edit')" :folder="$t('Employees')"/>
    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <validation-observer ref="Edit_Employee" v-if="!isLoading">
      <b-form @submit.prevent="Submit_Employee" enctype="multipart/form-data">
        <b-row>
          <b-col md="8">
            <b-card>
              <b-row>
                <!-- FirstName -->
                <b-col lg="6" md="6" sm="12" class="mb-2">
                  <validation-provider
                    ref="employeeFirstNameProvider"
                    name="FirstName"
                    :rules="{required:true}"
                    v-slot="validationContext"
                  >
                    <b-form-group :label="$t('FirstName') + ' ' + '*'">
                      <b-form-input
                        :state="getValidationState(validationContext)"
                        aria-describedby="FirstName-feedback"
                        label="FirstName"
                        :placeholder="$t('Enter_FirstName')"
                        v-model="employee.firstname"
                        @input="validationContext.validate"
                      ></b-form-input>
                      <b-form-invalid-feedback id="FirstName-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                 <!-- LastName -->
                <b-col lg="6" md="6" sm="12" class="mb-2">
                  <validation-provider
                    ref="employeeLastNameProvider"
                    name="LastName"
                    :rules="{required:true}"
                    v-slot="validationContext"
                  >
                    <b-form-group :label="$t('LastName') + ' ' + '*'">
                      <b-form-input
                        :state="getValidationState(validationContext)"
                        aria-describedby="LastName-feedback"
                        label="LastName"
                        :placeholder="$t('Enter_LastName')"
                        v-model="employee.lastname"
                        @input="validationContext.validate"
                      ></b-form-input>
                      <b-form-invalid-feedback id="LastName-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                 <!-- Gender -->
                <b-col lg="6" md="6" sm="12" class="mb-2">
                  <validation-provider ref="employeeGenderProvider" name="Gender" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Gender') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="employee.gender"
                        :reduce="label => label.value"
                        :placeholder="$t('Choose_Gender')"
                        :options="
                           [
                            {label: 'Male', value: 'male'},
                            {label: 'Female', value: 'female'}
                           ]"
                        @input="validationContext.validate"
                      ></v-select>
                      <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

               <!-- Birth_date  -->
                <b-col lg="6" md="6" sm="12" class="mb-2">
                  <b-form-group :label="$t('Birth_date')">
                      <Datepicker id="birth_date" name="birth_date" :placeholder="$t('Enter_Birth_date')" v-model="employee.birth_date" 
                          input-class="form-control back_important" format="yyyy-MM-dd"  @closed="employee.birth_date=formatDate(employee.birth_date)">
                      </Datepicker>
                    </b-form-group>
                </b-col>

              <!-- Email_Address -->
               <b-col lg="6" md="6" sm="12" class="mb-2">
                  <b-form-group :label="$t('Email_Address')">
                    <b-form-input
                      label="Email_Address"
                      :placeholder="$t('Enter_email_address')"
                      v-model="employee.email"
                    ></b-form-input>
                    </b-form-group>
                </b-col>

                 <!-- country -->
               <b-col lg="6" md="6" sm="12" class="mb-2">
                  <b-form-group :label="$t('Country')">
                    <b-form-input
                      label="country"
                      :placeholder="$t('Enter_Country')"
                      v-model="employee.country"
                    ></b-form-input>
                    </b-form-group>
                </b-col>

                <!-- phone -->
               <b-col lg="6" md="6" sm="12" class="mb-2">
                  <b-form-group :label="$t('Phone')">
                    <b-form-input
                      label="phone"
                      :placeholder="$t('Enter_Phone_Number')"
                      v-model="employee.phone"
                    ></b-form-input>
                    </b-form-group>
                </b-col>

                <!-- joining_date  -->
                 <b-col lg="6" md="6" sm="12" class="mb-2">
                    <b-form-group :label="$t('joining_date')">
                        <Datepicker id="joining_date" name="joining_date" :placeholder="$t('Enter_joining_date')" v-model="employee.joining_date" 
                            input-class="form-control back_important" format="yyyy-MM-dd"  @closed="employee.joining_date=formatDate(employee.joining_date)">
                        </Datepicker>
                    </b-form-group>
                </b-col>

                  <!-- Leaving_Date  -->
                 <b-col lg="6" md="6" sm="12" class="mb-2">
                    <b-form-group :label="$t('Leaving_Date')">
                        <Datepicker id="leaving_date" name="leaving_date" :placeholder="$t('Enter_Leaving_Date')" v-model="employee.leaving_date" 
                            input-class="form-control back_important" format="yyyy-MM-dd"  @closed="employee.leaving_date=formatDate(employee.leaving_date)">
                        </Datepicker>
                    </b-form-group>
                </b-col>

                <!-- Annual_Leave -->
                <b-col lg="6" md="6" sm="12" class="mb-2">
                  <validation-provider
                    ref="employeeTotalLeaveProvider"
                    name="total_leave"
                    :rules="{required:true}"
                    v-slot="validationContext"
                  >
                    <b-form-group :label="$t('Annual_Leave') + ' ' + '*'">
                      <b-form-input
                        :state="getValidationState(validationContext)"
                        aria-describedby="total_leave-feedback"
                        label="total_leave"
                        :placeholder="$t('Enter_Annual_Leave')"
                        v-model="employee.total_leave"
                        @input="validationContext.validate"
                      ></b-form-input>
                      <b-form-invalid-feedback id="total_leave-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                  <!-- Remaining_leave -->
               <b-col lg="6" md="6" sm="12" class="mb-2">
                  <b-form-group :label="$t('Remaining_leave')">
                    <b-form-input
                      disabled="disabled"
                      label="remaining_leave"
                      v-model="employee.remaining_leave"
                    ></b-form-input>
                    </b-form-group>
                </b-col>
             
                <!-- Company -->
                <b-col md="6" class="mb-2">
                  <validation-provider ref="employeeCompanyProvider" name="Company" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Company') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="employee.company_id"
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

                <!-- Department -->
                <b-col md="6" class="mb-2">
                  <validation-provider ref="employeeDepartmentProvider" name="Department" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Department') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="employee.department_id"
                        class="required"
                        required
                        @input="(val) => { Selected_Department(val); validationContext.validate(val); }"
                        :placeholder="$t('Department')"
                        :reduce="label => label.value"
                        :options="departments.map(departments => ({label: departments.department, value: departments.id}))"
                      />
                      <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                 <!-- Designation -->
                <b-col md="6" class="mb-2">
                  <validation-provider ref="employeeDesignationProvider" name="Designation" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Designation') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="employee.designation_id"
                        class="required"
                        required
                        @input="(val) => { Selected_Designation(val); validationContext.validate(val); }"
                        :placeholder="$t('Choose_Designation')"
                        :reduce="label => label.value"
                        :options="designations.map(designations => ({label: designations.designation, value: designations.id}))"
                      />
                      <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                 <!-- Office_Shift -->
                <b-col md="6" class="mb-2">
                  <validation-provider ref="employeeOfficeShiftProvider" name="Office_Shift" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Office_Shift') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="employee.office_shift_id"
                        class="required"
                        required
                        @input="(val) => { Selected_Office_shift(val); validationContext.validate(val); }"
                        :placeholder="$t('Choose_Office_Shift')"
                        :reduce="label => label.value"
                        :options="office_shifts.map(office_shifts => ({label: office_shifts.name, value: office_shifts.id}))"
                      />
                      <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>
              </b-row>
            </b-card>
          </b-col>
          <b-col md="12" class="mt-3">
             <b-button variant="primary" type="submit" :disabled="SubmitProcessing">{{$t('submit')}}</b-button>
              <div v-once class="typo__p" v-if="SubmitProcessing">
                <div class="spinner sm spinner-primary mt-3"></div>
              </div>
          </b-col>
        </b-row>
      </b-form>
    </validation-observer>
  </div>
</template>


<script>
import NProgress from "nprogress";
import Datepicker from 'vuejs-datepicker';

export default {
  metaInfo: {
    title: "Edit Employee"
  },
  components: {
    Datepicker
  },
  data() {
    return {
      
      isLoading: true,
      SubmitProcessing:false,
      data: new FormData(),
      companies: [],
      departments: [],
      designations: [],
      office_shifts: [],
      roles: {},
      employee: {}, 
    };
  },


  methods: {
    //------------- Submit Validation Edit Employee
    Submit_Employee() {
      this.$refs.Edit_Employee.validate().then(success => {
        if (!success) {
          this.makeToast(
            "danger",
            this.$t("Please_fill_the_form_correctly"),
            this.$t("Failed")
          );
        } else {
          this.Edit_Employee();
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

    //------ Validation State
    getValidationState({ dirty, validated, valid = null }) {
      return dirty || validated ? valid : null;
    },

    normalizeLookupList(data, keys) {
      if (Array.isArray(data)) {
        return data;
      }

      if (!data || typeof data !== "object") {
        return [];
      }

      for (let i = 0; i < keys.length; i++) {
        const key = keys[i];
        if (Array.isArray(data[key])) {
          return data[key];
        }
      }

      return [];
    },

    normalizeCompanyOptions(companies) {
      return companies
        .map((company) => {
          const companyId =
            company && company.id !== undefined
              ? company.id
              : company && company.ID !== undefined
              ? company.ID
              : "";
          const companyName =
            company && company.name !== undefined
              ? company.name
              : company && company.Name !== undefined
              ? company.Name
              : "";

          return {
            id: companyId,
            name: String(companyName),
          };
        })
        .filter((company) => company.id !== "" && company.name.trim() !== "");
    },

    normalizeDepartmentOptions(departments) {
      return departments
        .map((department) => {
          const departmentId =
            department && department.id !== undefined
              ? department.id
              : department && department.ID !== undefined
              ? department.ID
              : "";
          const departmentName =
            department && department.department !== undefined
              ? department.department
              : department && department.Department !== undefined
              ? department.Department
              : department && department.name !== undefined
              ? department.name
              : "";

          return {
            id: departmentId,
            department: String(departmentName),
          };
        })
        .filter(
          (department) =>
            department.id !== "" && department.department.trim() !== ""
        );
    },

    normalizeDesignationOptions(designations) {
      return designations
        .map((designation) => {
          const designationId =
            designation && designation.id !== undefined
              ? designation.id
              : designation && designation.ID !== undefined
              ? designation.ID
              : "";
          const designationName =
            designation && designation.designation !== undefined
              ? designation.designation
              : designation && designation.Designation !== undefined
              ? designation.Designation
              : designation && designation.name !== undefined
              ? designation.name
              : "";

          return {
            id: designationId,
            designation: String(designationName),
          };
        })
        .filter(
          (designation) =>
            designation.id !== "" && designation.designation.trim() !== ""
        );
    },

    normalizeOfficeShiftOptions(officeShifts) {
      return officeShifts
        .map((officeShift) => {
          const officeShiftId =
            officeShift && officeShift.id !== undefined
              ? officeShift.id
              : officeShift && officeShift.ID !== undefined
              ? officeShift.ID
              : "";
          const officeShiftName =
            officeShift && officeShift.name !== undefined
              ? officeShift.name
              : officeShift && officeShift.Name !== undefined
              ? officeShift.Name
              : "";

          return {
            id: officeShiftId,
            name: String(officeShiftName),
          };
        })
        .filter(
          (officeShift) =>
            officeShift.id !== "" && officeShift.name.trim() !== ""
        );
    },

     formatDate(d){
      var m1 = d.getMonth()+1;
      var m2 = m1 < 10 ? '0' + m1 : m1;
      var d1 = d.getDate();
      var d2 = d1 < 10 ? '0' + d1 : d1;
      return [d.getFullYear(), m2, d2].join('-');
    },

    //-------------- Employee Get Elements
    GetElements() {
      let id = this.$route.params.id;
      axios
        .get(`employees/${id}/edit`)
        .then(response => {
          const data = response && response.data ? response.data : {};
          this.employee = data.employee ? data.employee : {};
          this.companies = this.normalizeCompanyOptions(
            this.normalizeLookupList(data, [
              "companies",
              "Companies",
              "company",
              "Company",
            ])
          );
          this.departments = this.normalizeDepartmentOptions(
            this.normalizeLookupList(data, [
              "departments",
              "Departments",
              "department",
              "Department",
            ])
          );
          this.designations = this.normalizeDesignationOptions(
            this.normalizeLookupList(data, [
              "designations",
              "Designations",
              "designation",
              "Designation",
            ])
          );
          this.office_shifts = this.normalizeOfficeShiftOptions(
            this.normalizeLookupList(data, [
              "office_shifts",
              "OfficeShifts",
              "officeShifts",
              "office_shift",
              "OfficeShift",
            ])
          );
          this.isLoading = false;
          this.$nextTick(() => {
            this.$refs.Edit_Employee && this.$refs.Edit_Employee.reset();
            this.$refs.employeeFirstNameProvider &&
              this.$refs.employeeFirstNameProvider.validate(
                this.employee.firstname
              );
            this.$refs.employeeLastNameProvider &&
              this.$refs.employeeLastNameProvider.validate(
                this.employee.lastname
              );
            this.$refs.employeeGenderProvider &&
              this.$refs.employeeGenderProvider.validate(this.employee.gender);
            this.$refs.employeeTotalLeaveProvider &&
              this.$refs.employeeTotalLeaveProvider.validate(
                this.employee.total_leave
              );
            this.$refs.employeeCompanyProvider &&
              this.$refs.employeeCompanyProvider.validate(
                this.employee.company_id
              );
            this.$refs.employeeDepartmentProvider &&
              this.$refs.employeeDepartmentProvider.validate(
                this.employee.department_id
              );
            this.$refs.employeeDesignationProvider &&
              this.$refs.employeeDesignationProvider.validate(
                this.employee.designation_id
              );
            this.$refs.employeeOfficeShiftProvider &&
              this.$refs.employeeOfficeShiftProvider.validate(
                this.employee.office_shift_id
              );
          });
        })
        .catch(response => {
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        });
    },

    Selected_Company(value) {
            if (value === null) {
                this.employee.company_id = "";
                this.employee.department_id = "";
                this.employee.designation_id = "";
                this.employee.office_shift_id = "";
            }
            this.departments = [];
            this.designations = [];
            this.employee.department_id = "";
            this.employee.designation_id = "";
            this.employee.office_shift_id = "";
            this.Get_departments_by_company(value);
            this.Get_office_shift_by_company(value);
        },

        Selected_Department(value) {
            if (value === null) {
                this.employee.department_id = "";
                this.employee.designation_id = "";
            }
            this.designations = [];
            this.employee.designation_id = "";
            this.Get_designations_by_department(value);
        },


        Selected_Designation(value) {
            if (value === null) {
                this.employee.designation_id = "";
            }
        },

        Selected_Gender(value) {
            if (value === null) {
                this.employee.gender = "";
            }
        },

        
        Selected_Office_shift(value) {
            if (value === null) {
                this.employee.office_shift_id = "";
            }
        },


        
        //---------------------- Get_departments_by_company ------------------------------\\
        async Get_departments_by_company(value) {
        if (value === null || value === undefined || value === "") {
            this.departments = [];
            return;
        }

        const endpoints = [
          "/core/get_departments_by_company?id=" + value,
          "/get_departments_by_company?id=" + value
        ];

        for (const endpoint of endpoints) {
          try {
            const { data } = await axios.get(endpoint);
            const departments = this.normalizeLookupList(data, [
              "departments",
              "Departments",
              "department",
              "Department",
            ]);
            this.departments = this.normalizeDepartmentOptions(departments);
            return;
          } catch (error) {
            // Try fallback endpoint if the first endpoint fails.
          }
        }

        this.departments = [];
        this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        },

        //---------------------- Get designations by department ------------------------------\\
        Get_designations_by_department(value) {
        if (value === null || value === undefined || value === "") {
            this.designations = [];
            return;
        }

        axios
            .get("/core/get_designations_by_department?id=" + value)
            .then(({ data }) => {
            const designations = this.normalizeLookupList(data, [
                "designations",
                "Designations",
                "designation",
                "Designation",
            ]);
            this.designations = this.normalizeDesignationOptions(designations);
            });
        },

         //---------------------- Get_office_shift_by_company ------------------------------\\
         Get_office_shift_by_company(value) {
        if (value === null || value === undefined || value === "") {
            this.office_shifts = [];
            return;
        }

        axios
            .get("/core/get_office_shift_by_company?id=" + value)
            .then(({ data }) => {
            const officeShifts = this.normalizeLookupList(data, [
                "office_shifts",
                "OfficeShifts",
                "officeShifts",
                "office_shift",
                "OfficeShift",
            ]);
            this.office_shifts = this.normalizeOfficeShiftOptions(officeShifts);
            });
        },

    //------------------------------ Edit Employee ------------------------------\\
    Edit_Employee() {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      var self = this;
      self.SubmitProcessing = true;

        // Send Data with axios
        axios.put("employees/" + this.employee.id, {
          firstname: self.employee.firstname,
          lastname: self.employee.lastname,
          country: self.employee.country,
          email: self.employee.email,
          gender: self.employee.gender,
          phone: self.employee.phone,
          birth_date: self.employee.birth_date,
          company_id: self.employee.company_id,
          department_id: self.employee.department_id,
          designation_id: self.employee.designation_id,
          office_shift_id: self.employee.office_shift_id,
          joining_date: self.employee.joining_date,
          leaving_date: self.employee.leaving_date,
          total_leave: self.employee.total_leave,

        }).then(response => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          self.SubmitProcessing = false;
          this.$router.push({ name: "employees_list" });
          this.makeToast(
            "success",
            this.$t("Updated_in_successfully"),
            this.$t("Success")
          );
        })
        .catch(error => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
          self.SubmitProcessing = false;
        });
    }
  }, //end Methods

  //-----------------------------Created function-------------------

  created: function() {
    this.GetElements();
  }
};
</script>

