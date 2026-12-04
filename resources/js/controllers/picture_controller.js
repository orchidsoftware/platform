import ApplicationController from "./application_controller";
import { uploadFile } from "../helpers/upload";

export default class extends ApplicationController {
    /**
     * @type {string[]}
     */

    static targets = ["source", "upload"];

    /**
     *
     */
    connect() {
        const image = this.data.get("url")
            ? this.data.get("url")
            : this.data.get(`value`);

        if (image) {
            this.element.querySelector(".picture-preview").src = image;
            return;
        }

        this.element.querySelector(".picture-preview").classList.add("none");
        this.element.querySelector(".picture-remove").classList.add("none");
    }

    /**
     * Event for uploading image
     *
     * @param event
     */
    upload(event) {
        if (!event.target.files[0]) {
            return;
        }

        const maxFileSize = this.data.get("max-file-size");
        if (event.target.files[0].size / 1024 / 1024 > maxFileSize) {
            this.alert(
                "Validation error",
                `The download file is too large. Max size: ${maxFileSize} MB`
            );
            event.target.value = null;
            return;
        }

        const reader = new FileReader();
        reader.readAsDataURL(event.target.files[0]);

        reader.onloadend = () => {
            const element = this.element;
            uploadFile(this.prefix("/files"), event.target.files[0], {
                data: {
                    storage: this.data.get("storage"),
                    group: this.data.get("groups"),
                    path: this.data.get("path"),
                    acceptedFiles: this.data.get("accepted-files"),
                },
            })
                .then(data => {
                    const image = data.url;
                    const targetValue = this.data.get("target");

                    element.querySelector(".picture-preview").src = image;
                    element
                        .querySelector(".picture-preview")
                        .classList.remove("none");
                    element
                        .querySelector(".picture-remove")
                        .classList.remove("none");
                    element.querySelector(".picture-path").value =
                        data[targetValue];

                    // add event for listener
                    element
                        .querySelector(".picture-path")
                        .dispatchEvent(new Event("change"));
                })
                .catch(error => {
                    this.alert("Validation error", "File upload error");
                    console.warn(error);
                });
        };
    }

    /**
     *
     */
    clear() {
        this.element.querySelector(".picture-path").value = "";
        this.element.querySelector(".picture-input").value = "";
        this.element.querySelector(".picture-preview").src = "";
        this.element.querySelector(".picture-preview").classList.add("none");
        this.element.querySelector(".picture-remove").classList.add("none");
    }
}
