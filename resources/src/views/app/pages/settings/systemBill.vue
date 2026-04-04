
<!-- System Setting Component.vue -->
<template>
  <div class="main-content">
    <breadcumb :page="$t('SystemBill')" :folder="$t('Settings')" />

    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>

    <div class="d-flex" style="justify-content: space-between;">
      <div>

        <div class="d-flex ">
          <div class="form-data m-4">
            <label for="headerImage">
              {{ $t('HeaderImage') }}
              <div class="image-upload">
                <input type="file" id="headerImage" ref="headerFileInput" @change="handleHeaderFileChange" />
                <span id="camera-icon"><i class="fa fa-camera"></i></span>

                <img v-if="headerImageURL" :src="headerImageURL" alt="Header Bill Image" />
                <span class="cross-icon" v-if="headerImageURL" @click.prevent="handleRemoveHeaderImage">
                  <i class="fa-solid fa-xmark cross-icon-btn"></i>
                </span>
              </div>
            </label>
          </div>
          <!-- <img src="public/images/footer/footer_1691156626.png" /> -->
          <!-- <b-img src="public/images/footer/footer_1691156626.png"></b-img> -->


          <div class="form-data mt-4">
            <label for="footerImage">
              {{ $t('FooterImage') }}

              <div class="image-upload">
                <input type="file" id="footerImage" ref="footerFileInput" @change="handleFooterFileChange" />
                <span id="camera-icon"><i class="fa fa-camera"></i></span>
                <img v-if="footerImageURL" :src="footerImageURL" alt="Footer Bill Image" />
                <span class="cross-icon" v-if="footerImageURL" @click.prevent="handleRemoveFooterImage">
                  <i class="fa-solid fa-xmark cross-icon-btn"></i>
                </span>
              </div>
            </label>
          </div>


        </div>
        <button class="btn btn-rounded btn-btn btn-primary btn-icon m-1 btn-sm" @click="uploadImages">
          <!-- Upload Images -->
          {{ $t('UploadBillImage') }}
        </button>

        <button class="btn btn-rounded btn-btn btn-danger btn-icon m-1 btn-sm" @click="deleteImages">
          {{ $t('DeleteBillImage') }}
        </button>
      </div>

      <div class="card p-2" style="width: 300px;">
        <!-- Brand  -->
        <b-col class="mt-3" style="align-self: center;">
          <b-form-group label="Bill">

              <v-select
                placeholder="Choose Your B ill"
                @input="selectItem"
                :reduce="label => label.value"
                v-model="bill.bill_id"
                :options="billOptions"
              />
              <p class="text-muted small mt-2 mb-0">
                Selected Bill: {{ selectedBillLabel }}
              </p>
          </b-form-group>
          <button class="btn btn-rounded btn-btn btn-primary btn-icon m-1 btn-sm mt-3" @click="updateBill">
            {{ $t('SetBillType') }}
          </button>
        </b-col>


      </div>

    </div>

  </div>
</template>



<script>
import axios from 'axios';
import '@fortawesome/fontawesome-free/css/all.css'; // Import Font Awesome CSS


export default {
  data() {
    return {
      billOptions: [
        { label: 'POS Bill', value: 0 },
        { label: 'Bill With Detaild Options', value: 1 },
        { label: 'Bill With Less Options En', value: 2 },
        { label: 'Bill With Less Options FA', value: 3 }
      ],
      bill: {
        bill_id: null // You can set a default value here if needed
      },
      // Other data properties
      headerImageURL: null,
      footerImageURL: null,
      selectedHeaderFile: null,
      selectedFooterFile: null,
      bill_images_id: null,
      bill_type: null,
    };
  },

  computed: {
    selectedBillLabel() {
      const selectedBill = this.billOptions.find(
        option => option.value === this.bill.bill_id
      );

      return selectedBill ? selectedBill.label : 'None';
    }
  },

  methods: {
    selectItem(selectedBillId) {
      this.bill.bill_id = selectedBillId;
      this.bill_type = selectedBillId;
    },
    handleHeaderFileChange(event) {
      this.selectedHeaderFile = event.target.files[0];
      this.headerImageURL = URL.createObjectURL(this.selectedHeaderFile);
    },


    handleFooterFileChange(event) {
      this.selectedFooterFile = event.target.files[0];
      this.footerImageURL = URL.createObjectURL(this.selectedFooterFile);
    },

    handleRemoveHeaderImage() {
      this.headerImageURL = null;
      this.$refs.headerFileInput.value = null;


    },
    handleRemoveFooterImage() {
      this.footerImageURL = null;
      this.$refs.footerFileInput.value = null;

    },

    //------ Toast
    makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },

    async updateBill() {
      const selectedBillType = this.bill.bill_id;

      if (selectedBillType === null || selectedBillType === undefined) {
        this.makeToast("warning", this.$t("Choose your bill first"), this.$t("Warning"));
        return;
      }
      const formData = new FormData();
      formData.append('id',this.bill_images_id);
      formData.append('bill_type',selectedBillType);


      try {
        const response = await axios.post('update_bill_images',formData);
        this.makeToast(
          "success",
          this.$t(response.data.message),
          this.$t("Success")
        );
        this.get_bill_images()


      } catch (error) {
        console.error("Upload Error:", error.errors);
      }

    },


    async uploadImages() {


      const formData = new FormData();
      formData.append("headerImage", this.selectedHeaderFile);
      formData.append("footerImage", this.selectedFooterFile);
      formData.append("imagesID", this.bill_images_id);

      try {
        const response = await axios.post('/bill_images', formData);


        this.makeToast(
          "success",
          this.$t(response.data.message),
          this.$t("Success")
        );
        this.get_bill_images()

        // Clear the selected files and image URLs after successful upload
        this.selectedHeaderFile = null;
        this.selectedFooterFile = null;
        this.headerImageURL = null;
        this.footerImageURL = null;
      } catch (error) {
        console.error("Upload Error:", error.errors);
        // this.makeToast("danger", this.$t("Failed to upload images"), this.$t("Failed"));
      }
    },


    // deleteImages

    //---------------------------------- delete bill images ----------------\\

    async deleteImages(){
      const formData = new FormData();
      formData.append('id',this.bill_images_id);

      try {

        const response = await axios.post('delete_bill_images',formData);

        this.makeToast(
          "success",
          this.$t(response.data.message),
          this.$t("Success")
        );
        // Clear the selected files and image URLs after successful upload
        this.selectedHeaderFile = null;
        this.selectedFooterFile = null;
        this.headerImageURL = null;
        this.footerImageURL = null;




      } catch (error) {
        console.error("Upload Error:", error.errors);


      }

    },



    //---------------------------------- get bill images ----------------\\
    get_bill_images() {
      axios
        .get("get_bill_images")
        .then(response => {
          console.log(response.data)
          const data = response.data.bill_images[0];
          this.bill_images_id = response.data.bill_images[0].id
          this.bill.bill_id = response.data.bill_images[0].bill_type;
          this.bill_type = response.data.bill_images[0].bill_type;
          if (data.header_image) {
            this.headerImageURL = '/images/headers/' + data.header_image;
          }
          if (data.footer_image) {
            this.footerImageURL = '/images/footers/' + data.footer_image;
          }



        })
        .catch(error => {
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
        });
    }





  },


  created: function () {
    this.get_bill_images()




  }
};
</script>

<style>
/* Styles specific to this component go here */

.image-upload {
  position: relative;
  width: 150px;
  height: 150px;
  border: 3px dotted #ccc;
  /* Use dotted border */
  border-radius: 10px;
  overflow: hidden;
  margin-bottom: 10px;
  /* Add some spacing between image-upload containers */
}

.image-upload:hover {
  transform: scale(1.1);
}

.image-upload img {
  width: 100%;
  height: 100%;
  cursor: pointer;
}

.image-upload input[type="file"] {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}

/* Camera icon styles */
.image-upload::before {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 16px;
  height: 16px;
  /* background-image: url('~./camera-icon.png'); Use the require() function to reference the camera icon image */
  background-size: cover;
}

/* Add styles for labels */
.image-upload label {
  display: block;
  text-align: center;
  margin-top: 5px;
}

.headerImage {
  position: absolute;
  top: 0%;
  left: 0%;
}

#camera-icon {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  /* z-index: -1; */
  opacity: .2;
  cursor: pointer;
}

#camera-icon i {
  transform: scale(1.7);
}

.cross-icon-btn {

  color: #ffffff;
  font-size: 10px;
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);


}

.cross-icon {
  position: absolute;
  top: 5%;
  left: 83%;
  background-color: rgba(215, 199, 199, 0.666);
  width: 20px;
  height: 20px;
  display: flex;
  justify-content: center;
  align-items: center;
  border-radius: 50%;
  cursor: pointer;
}

.cross-icon:hover {
  background-color: rgba(255, 115, 0, 0.43);
}
</style>


