<template>
  <div class="main-content">
    <breadcumb :page="$t('BackupDatabase')" :folder="$t('Settings')"/>

    <div v-if="isLoading" class="loading_page spinner spinner-primary mr-3"></div>
    <div
      v-if="!isLoading"
      class="d-flex justify-content-center align-items-center"
      style="min-height: 60vh;"
    >
      <div class="d-flex flex-column align-items-center">
        <b-button
          @click="GenerateBackup()"
          type="button"
          class="btn btn-primary btn-icon btn-lg"
        >
          <span class="ul-btn__text">{{$t('GenerateBackup')}}</span>
        </b-button>
        <div class="mt-3 d-flex align-items-center">
          <span class="cursor-pointer" @click="GenerateBackup()">
            <i class="i-Download text-30 text-primary"></i>
          </span>
          <span class="cursor-pointer ml-3" @click="GenerateBackup()">
            <i class="i-Database text-30 text-primary"></i>
          </span>
        </div>
      </div>
    </div>
  </div>
</template>



<script>
import NProgress from "nprogress";

export default {
  metaInfo: {
    title: "Backup"
  },
  data() {
    return {
      backups: [],
      isLoading: true,
      totalRows: ""
    };
  },

  computed: {
    columns() {
      return [
        {
          label: this.$t("date"),
          field: "date",
          tdClass: "text-left",
          thClass: "text-left"
        },
        {
          label: this.$t("Filesize"),
          field: "size",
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
    }
  },

  methods: {
    //---------------------------------- Generate Backup --------------------\\

    GenerateBackup() {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      axios
        .get("generate_new_backup")
        .then(response => {
          this.Get_Backups().then(getResponse => {
            if (getResponse) {
              this.downloadLatestBackup();
            }
          });
          // Complete the animation of the  progress bar.
          setTimeout(() => NProgress.done(), 500);
        })
        .catch(response => {
          // Complete the animation of the  progress bar.
          setTimeout(() => NProgress.done(), 500);
        });
    },

  
    //----------------------------------------  Get All backups -------------------------\\
    Get_Backups() {
      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      return axios
        .get("get_backup")
        .then(response => {
          this.backups = response.data.backups;
          this.totalRows = response.data.totalRows;

          // Complete the animation of theprogress bar.
          NProgress.done();
          this.isLoading = false;
          return response;
        })
        .catch(response => {
          // Complete the animation of theprogress bar.
          NProgress.done();
          setTimeout(() => {
            this.isLoading = false;
          }, 500);
          return null;
        });
    },

    //--------------------------------- Download Backup --------------------\\
    async DownloadBackup(name) {
      if (!name) {
        return;
      }
      let fileHandle = null;
      if (typeof window.showSaveFilePicker === "function") {
        try {
          fileHandle = await window.showSaveFilePicker({
            suggestedName: name,
            types: [
              {
                description: "SQL Backup",
                accept: {
                  "application/sql": [".sql"],
                  "application/octet-stream": [".sql"]
                }
              }
            ]
          });
        } catch (err) {
          if (err && err.name === "AbortError") {
            return;
          }
          fileHandle = null;
        }
      }

      // Start the progress bar.
      NProgress.start();
      NProgress.set(0.1);
      axios
        .get("get_backup?download=" + encodeURIComponent(name), {
          responseType: "blob",
          headers: {
            "Content-Type": "application/json"
          }
        })
        .then(async response => {
          const blob = new Blob([response.data]);
          if (fileHandle) {
            try {
              const writable = await fileHandle.createWritable();
              await writable.write(blob);
              await writable.close();
            } catch (err) {
              this.triggerBrowserDownload(blob, name);
            }
          } else {
            this.triggerBrowserDownload(blob, name);
          }
          // Complete the animation of the  progress bar.
          setTimeout(() => NProgress.done(), 500);
        })
        .catch(() => {
          // Complete the animation of the  progress bar.
          setTimeout(() => NProgress.done(), 500);
        });
    },

    triggerBrowserDownload(blob, name) {
      const url = window.URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.setAttribute("download", name);
      document.body.appendChild(link);
      link.click();
      link.remove();
      setTimeout(() => {
        window.URL.revokeObjectURL(url);
      }, 1000);
    },

    downloadLatestBackup() {
      if (!Array.isArray(this.backups) || this.backups.length === 0) {
        return;
      }
      const names = this.backups
        .map(item => item.date)
        .filter(name => name);
      if (names.length === 0) {
        return;
      }
      names.sort();
      const latestName = names[names.length - 1];
      if (latestName) {
        this.DownloadBackup(latestName);
      }
    },

    //--------------------------------- Delete Backup --------------------\\
    DeleteBackup(date) {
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
            .delete("delete_backup/" + date)
            .then(() => {
              this.$swal(
                this.$t("Delete.Deleted"),
                this.$t("Delete.BackupDeleted"),
                "success"
              );

              Fire.$emit("Delete_Backup");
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
    }
  }, //end Method

  //----------------------------- Created function-------------------
  created: function() {
    this.Get_Backups();

    Fire.$on("Generate_Backup", () => {
      setTimeout(() => {
        this.Get_Backups();
      }, 500);
    });

    Fire.$on("Delete_Backup", () => {
      setTimeout(() => {
        this.Get_Backups();
        // Complete the animation of the  progress bar.
        NProgress.done();
      }, 500);
    });
  }
};
</script>
