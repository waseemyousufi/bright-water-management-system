<template>
  <div class="main-content employee-create-page">
    <breadcumb :page="$t('Add_Employee')" :folder="$t('Employees')"/>
    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <validation-observer ref="Create_Employee" v-if="!isLoading">
      <b-form @submit.prevent="Submit_Employee" enctype="multipart/form-data">
        <b-row>
          <b-col md="8" class="mx-auto">
                    <b-card class="employee-form-card">
              <b-row>
                <!-- FirstName -->
                <b-col lg="6" md="6" sm="12" class="mb-2">
                  <validation-provider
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
                  <validation-provider name="Gender" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Gender') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="employee.gender"
                        :reduce="label => label.value"
                        :placeholder="$t('Choose_Gender')"
                        @input="(val) => validationContext.validate(val)"
                        :options="
                           [
                            {label: 'Male', value: 'male'},
                            {label: 'Female', value: 'female'}
                           ]"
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
                      label="Country"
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
             
                <!-- Company -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Company" :rules="{ required: true}" v-slot="validationContext">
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
                  <validation-provider name="Department" :rules="{ required: true}" v-slot="validationContext">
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
                  <validation-provider name="Designation" :rules="{ required: true}" v-slot="validationContext">
                    <b-form-group :label="$t('Designation') + ' ' + '*'">
                      <v-select
                        :class="{'is-invalid': !!validationContext.errors.length}"
                        :state="validationContext.errors[0] ? false : (validationContext.valid ? true : null)"
                        v-model="employee.designation_id"
                        class="required"
                        required
                        @input="(val) => { Selected_Designation(val); validationContext.validate(val); }"
                        :placeholder="$t('Choose_Designation')"
                        :append-to-body="true"
                        :calculate-position="positionDesignationDropdown"
                        :reduce="label => label.value"
                        :options="designations.map(designations => ({label: designations.designation, value: designations.id}))"
                      />
                      <b-form-invalid-feedback>{{ validationContext.errors[0] }}</b-form-invalid-feedback>
                    </b-form-group>
                  </validation-provider>
                </b-col>

                 <!-- Office_Shift -->
                <b-col md="6" class="mb-2">
                  <validation-provider name="Office_Shift" :rules="{ required: true}" v-slot="validationContext">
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
          <b-col md="12" class="mt-3 employee-submit-actions">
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
    title: "Create Employee"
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
      all_departments: [],
      all_designations: [],
      all_office_shifts: [],
      roles: {},
      employee: {
          firstname: "",
          lastname:"",
          country:"",
          email:"",
          gender:"",
          phone:"",
          birth_date:"",
          department_id:"",
          designation_id:"",
          office_shift_id:"",
          joining_date:"",
          company_id:"",
      }, 
    };
  },


  methods: {
    //------------- Submit Validation Create Employee
    Submit_Employee() {
      this.$refs.Create_Employee.validate().then(success => {
        if (!success) {
          this.makeToast(
            "danger",
            this.$t("Please_fill_the_form_correctly"),
            this.$t("Failed")
          );
        } else {
          this.Create_Employee();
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

    formatDate(d){
      var m1 = d.getMonth()+1;
      var m2 = m1 < 10 ? '0' + m1 : m1;
      var d1 = d.getDate();
      var d2 = d1 < 10 ? '0' + d1 : d1;
      return [d.getFullYear(), m2, d2].join('-');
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

      if (Array.isArray(data.data)) {
        return data.data;
      }

      for (let i = 0; i < keys.length; i++) {
        const key = keys[i];
        if (Array.isArray(data[key])) {
          return data[key];
        }
      }

      if (data.data && typeof data.data === "object") {
        for (let i = 0; i < keys.length; i++) {
          const key = keys[i];
          if (Array.isArray(data.data[key])) {
            return data.data[key];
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

    buildLookupEndpoints(basePath, value) {
      const normalizedValue = this.normalizeSelectValue(value);
      if (
        normalizedValue === null ||
        normalizedValue === undefined ||
        String(normalizedValue).trim() === ""
      ) {
        return [];
      }

      const safeValue = encodeURIComponent(normalizedValue);
      return [
        `core/${basePath}?id=${safeValue}`,
        `${basePath}?id=${safeValue}`,
      ];
    },

    async fetchLookupOptions(endpoints, keys, normalizer) {
      for (const endpoint of endpoints) {
        try {
          const response = await axios.get(endpoint);
          const data = response && response.data ? response.data : {};
          const options = this.normalizeLookupList(data, keys);
          const normalizedOptions = normalizer(options);
          if (normalizedOptions.length > 0) {
            return normalizedOptions;
          }
        } catch (error) {
          // Try fallback endpoint if the previous endpoint fails.
        }
      }

      return [];
    },

    async preloadEmployeeLookups() {
      const [departments, designations, officeShifts] = await Promise.all([
        this.fetchLookupOptions(
          [
            "core/get_departments_by_company",
            "departments?limit=-1&SortField=id&SortType=desc&page=1",
          ],
          ["departments", "Departments", "department", "Department"],
          this.normalizeDepartmentOptions
        ),
        this.fetchLookupOptions(
          [
            "core/get_designations_by_department",
            "designations?limit=-1&SortField=id&SortType=desc&page=1",
          ],
          ["designations", "Designations", "designation", "Designation"],
          this.normalizeDesignationOptions
        ),
        this.fetchLookupOptions(
          [
            "core/get_office_shift_by_company",
            "office_shift?limit=-1&SortField=id&SortType=desc&page=1",
          ],
          [
            "office_shifts",
            "OfficeShifts",
            "officeShifts",
            "office_shift",
            "OfficeShift",
          ],
          this.normalizeOfficeShiftOptions
        ),
      ]);

      this.all_departments = departments;
      this.all_designations = designations;
      this.all_office_shifts = officeShifts;

      this.departments = departments.map((department) => ({
        id: department.id,
        department: department.department,
      }));

      this.designations = designations.map((designation) => ({
        id: designation.id,
        designation: designation.designation,
      }));

      this.office_shifts = officeShifts.map((officeShift) => ({
        id: officeShift.id,
        name: officeShift.name,
      }));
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
          const companyId =
            department && department.company_id !== undefined
              ? department.company_id
              : department && department.companyId !== undefined
              ? department.companyId
              : department &&
                department.company &&
                department.company.id !== undefined
              ? department.company.id
              : "";

          return {
            id: departmentId,
            department: String(departmentName),
            company_id: companyId,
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
          const departmentId =
            designation && designation.department_id !== undefined
              ? designation.department_id
              : designation && designation.departmentId !== undefined
              ? designation.departmentId
              : designation &&
                designation.department &&
                designation.department.id !== undefined
              ? designation.department.id
              : "";

          return {
            id: designationId,
            designation: String(designationName),
            department_id: departmentId,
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
          const companyId =
            officeShift && officeShift.company_id !== undefined
              ? officeShift.company_id
              : officeShift && officeShift.companyId !== undefined
              ? officeShift.companyId
              : officeShift &&
                officeShift.company &&
                officeShift.company.id !== undefined
              ? officeShift.company.id
              : "";

          return {
            id: officeShiftId,
            name: String(officeShiftName),
            company_id: companyId,
          };
        })
        .filter(
          (officeShift) => officeShift.id !== "" && officeShift.name.trim() !== ""
        );
    },

    //-------------- Employee Get Elements
    async GetElements() {
      const endpoints = ["get_all_company"];

      for (const endpoint of endpoints) {
        try {
          const response = await axios.get(endpoint);
          const data = response && response.data ? response.data : {};
          const companies = this.normalizeLookupList(data, [
            "companies",
            "Companies",
            "company",
            "Company",
          ]);
          const normalizedCompanies = this.normalizeCompanyOptions(companies);
          if (normalizedCompanies.length > 0) {
            this.companies = normalizedCompanies;
            await this.preloadEmployeeLookups();
            this.isLoading = false;
            return;
          }
        } catch (error) {
          // Try fallback endpoint if the previous endpoint fails.
        }
      }

      this.companies = [];
      await this.preloadEmployeeLookups();
      this.isLoading = false;
      this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
    },

        Selected_Company(value) {
            const companyId = this.normalizeSelectValue(value);
            if (companyId === null || companyId === undefined || companyId === "") {
                this.employee.company_id = "";
                this.employee.department_id = "";
                this.employee.designation_id = "";
                this.employee.office_shift_id = "";
                this.departments = this.all_departments.map((department) => ({
                  id: department.id,
                  department: department.department,
                }));
                this.designations = this.all_designations.map((designation) => ({
                  id: designation.id,
                  designation: designation.designation,
                }));
                this.office_shifts = this.all_office_shifts.map((officeShift) => ({
                  id: officeShift.id,
                  name: officeShift.name,
                }));
                return;
            }
            this.employee.company_id = companyId;
            this.employee.department_id = "";
            this.employee.designation_id = "";
            this.employee.office_shift_id = "";
            this.departments = [];
            this.designations = [];
            this.office_shifts = [];
            this.Get_departments_by_company(companyId);
            this.Get_office_shift_by_company(companyId);

        },

        Selected_Department(value) {
            const departmentId = this.normalizeSelectValue(value);
            if (departmentId === null || departmentId === undefined || departmentId === "") {
                this.employee.department_id = "";
                this.employee.designation_id = "";
                this.designations = [];
                return;
            }
            this.employee.department_id = departmentId;
            this.employee.designation_id = "";
            this.designations = [];
            this.Get_designations_by_department(departmentId);
        },

        Selected_Designation(value) {
            const designationId = this.normalizeSelectValue(value);
            if (designationId === null || designationId === undefined || designationId === "") {
                this.employee.designation_id = "";
            }
        },

         Selected_Office_shift(value) {
            const officeShiftId = this.normalizeSelectValue(value);
            if (officeShiftId === null || officeShiftId === undefined || officeShiftId === "") {
                this.employee.office_shift_id = "";
            }
        },

        //---------------------- Get_departments_by_company ------------------------------\\
        async Get_departments_by_company(value) {
        if (value === null || value === undefined || value === "") {
            this.departments = this.all_departments.map((department) => ({
              id: department.id,
              department: department.department,
            }));
            return;
        }

        const companyId = String(this.normalizeSelectValue(value));
        const filteredFromCache = this.all_departments.filter(
          (department) =>
            department.company_id === "" ||
            String(department.company_id) === companyId
        );

        if (filteredFromCache.length > 0) {
          this.departments = filteredFromCache.map((department) => ({
            id: department.id,
            department: department.department,
          }));
          return;
        }

        const endpoints = [
          `core/get_departments_by_company?id=${encodeURIComponent(companyId)}`,
          "departments?limit=-1&SortField=id&SortType=desc&page=1",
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
            const normalizedDepartments = this.normalizeDepartmentOptions(
              departments
            );
            if (normalizedDepartments.length > 0) {
              this.all_departments = normalizedDepartments;
            }
            const filteredDepartments = normalizedDepartments.filter(
              (department) =>
                department.company_id === "" ||
                String(department.company_id) === companyId
            );
            const resolvedDepartments =
              filteredDepartments.length > 0
                ? filteredDepartments
                : normalizedDepartments;
            this.departments = resolvedDepartments.map((department) => ({
              id: department.id,
              department: department.department,
            }));
            if (this.departments.length > 0) {
              return;
            }
          } catch (error) {
            // Try fallback endpoint if the first endpoint fails.
          }
        }

        this.departments = this.all_departments.map((department) => ({
          id: department.id,
          department: department.department,
        }));
        },

        //---------------------- Get designations by department ------------------------------\\
        async Get_designations_by_department(value) {
        if (value === null || value === undefined || value === "") {
            this.designations = this.all_designations.map((designation) => ({
              id: designation.id,
              designation: designation.designation,
            }));
            return;
        }

        const departmentId = String(this.normalizeSelectValue(value));
        const filteredFromCache = this.all_designations.filter(
          (designation) =>
            designation.department_id === "" ||
            String(designation.department_id) === departmentId
        );

        if (filteredFromCache.length > 0) {
          this.designations = filteredFromCache.map((designation) => ({
            id: designation.id,
            designation: designation.designation,
          }));
          return;
        }

        const endpoints = [
          `core/get_designations_by_department?id=${encodeURIComponent(
            departmentId
          )}`,
          "designations?limit=-1&SortField=id&SortType=desc&page=1",
        ];

        for (const endpoint of endpoints) {
          try {
            const { data } = await axios.get(endpoint);
            const designations = this.normalizeLookupList(data, [
              "designations",
              "Designations",
              "designation",
              "Designation",
            ]);
            const normalizedDesignations = this.normalizeDesignationOptions(
              designations
            );
            if (normalizedDesignations.length > 0) {
              this.all_designations = normalizedDesignations;
            }
            const filteredDesignations = normalizedDesignations.filter(
              (designation) =>
                designation.department_id === "" ||
                String(designation.department_id) === departmentId
            );
            const resolvedDesignations =
              filteredDesignations.length > 0
                ? filteredDesignations
                : normalizedDesignations;
            this.designations = resolvedDesignations.map((designation) => ({
              id: designation.id,
              designation: designation.designation,
            }));
            if (this.designations.length > 0) {
              return;
            }
          } catch (error) {
            // Try fallback endpoint if the first endpoint fails.
          }
        }

        this.designations = this.all_designations.map((designation) => ({
          id: designation.id,
          designation: designation.designation,
        }));
        },

        //---------------------- Get_office_shift_by_company ------------------------------\\
        async Get_office_shift_by_company(value) {
        if (value === null || value === undefined || value === "") {
            this.office_shifts = this.all_office_shifts.map((officeShift) => ({
              id: officeShift.id,
              name: officeShift.name,
            }));
            return;
        }

        const companyId = String(this.normalizeSelectValue(value));
        const filteredFromCache = this.all_office_shifts.filter(
          (officeShift) =>
            officeShift.company_id === "" ||
            String(officeShift.company_id) === companyId
        );

        if (filteredFromCache.length > 0) {
          this.office_shifts = filteredFromCache.map((officeShift) => ({
            id: officeShift.id,
            name: officeShift.name,
          }));
          return;
        }

        const endpoints = [
          `core/get_office_shift_by_company?id=${encodeURIComponent(companyId)}`,
          "office_shift?limit=-1&SortField=id&SortType=desc&page=1",
        ];

        for (const endpoint of endpoints) {
          try {
            const { data } = await axios.get(endpoint);
            const officeShifts = this.normalizeLookupList(data, [
              "office_shifts",
              "OfficeShifts",
              "officeShifts",
              "office_shift",
              "OfficeShift",
            ]);
            const normalizedOfficeShifts = this.normalizeOfficeShiftOptions(
              officeShifts
            );
            if (normalizedOfficeShifts.length > 0) {
              this.all_office_shifts = normalizedOfficeShifts;
            }
            const filteredOfficeShifts = normalizedOfficeShifts.filter(
              (officeShift) =>
                officeShift.company_id === "" ||
                String(officeShift.company_id) === companyId
            );
            const resolvedOfficeShifts =
              filteredOfficeShifts.length > 0
                ? filteredOfficeShifts
                : normalizedOfficeShifts;
            this.office_shifts = resolvedOfficeShifts.map((officeShift) => ({
              id: officeShift.id,
              name: officeShift.name,
            }));
            if (this.office_shifts.length > 0) {
              return;
            }
          } catch (error) {
            // Try fallback endpoint if the first endpoint fails.
          }
        }

        this.office_shifts = this.all_office_shifts.map((officeShift) => ({
          id: officeShift.id,
          name: officeShift.name,
        }));
        },

    //------------------------------ Create new Employee ------------------------------\\
    Create_Employee() {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      var self = this;
      self.SubmitProcessing = true;

        // Send Data with axios
       axios.post("employees", {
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

        }).then(response => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          self.SubmitProcessing = false;
          this.$router.push({ name: "employees_list" });
          this.makeToast(
            "success",
            this.$t("Successfully_Created"),
            this.$t("Success")
          );
        })
        .catch(error => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
          self.SubmitProcessing = false;
        });
    },

    positionDesignationDropdown(dropdownList, component, { width, top, left }) {
      const scrollY = window.scrollY || window.pageYOffset || 0;
      const viewportHeight =
        window.innerHeight || document.documentElement.clientHeight || 0;
      const toggle =
        component && component.$refs ? component.$refs.toggle : null;
      const toggleRect = toggle ? toggle.getBoundingClientRect() : null;
      const parsedTop = typeof top === "string" ? parseFloat(top) : top;
      const parsedLeft = typeof left === "string" ? parseFloat(left) : left;
      const toggleHeight = toggleRect ? toggleRect.height : 0;
      const toggleTop = toggleRect
        ? toggleRect.top + scrollY
        : Math.max(0, parsedTop - toggleHeight);
      const dropdownHeight = Math.min(
        dropdownList.scrollHeight || 0,
        260
      );
      const spaceAbove = toggleTop - scrollY;
      const maxHeight = Math.min(
        260,
        Math.max(120, spaceAbove - 8)
      );
      const computedTop = Math.max(scrollY + 8, toggleTop - maxHeight);

      dropdownList.style.width = typeof width === "string" ? width : `${width}px`;
      dropdownList.style.top = `${computedTop}px`;
      dropdownList.style.left = typeof left === "string" ? left : `${parsedLeft}px`;
      dropdownList.style.bottom = "auto";
      dropdownList.style.zIndex = "99999";
      dropdownList.style.maxHeight = `${maxHeight}px`;
      dropdownList.style.overflowY = "auto";
      dropdownList.style.overflowX = "hidden";
      dropdownList.classList.add("employee-designation-dropdown");
    }
  }, //end Methods

  //-----------------------------Created function-------------------

  created: function() {
    this.GetElements();
  }
};
</script>

<style>
.employee-create-page .card {
  overflow: visible !important;
}

.employee-create-page .v-select {
  position: relative;
  z-index: 3;
}

.employee-create-page .v-select.vs--open {
  z-index: 10;
}

.employee-create-page .v-select .vs__dropdown-menu {
  z-index: 3000 !important;
}

.employee-designation-dropdown {
  z-index: 99999 !important;
}

.employee-create-page .employee-form-card {
  width: 100%;
  max-width: 980px;
  margin-left: auto;
  margin-right: auto;
}

.employee-create-page .employee-submit-actions {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  padding-inline-start: 6rem;
}

.employee-create-page button[type="submit"] {
  position: relative;
  z-index: 0;
}
</style>

