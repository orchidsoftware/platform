import ApplicationController from "./application_controller";
import Quill from "quill";
import { uploadFile } from "../helpers/upload";

export default class extends ApplicationController {
    /**
     *
     */
    connect() {
        if (this.editor && this.element.contains(this.editor.root)) return;

        const quill = Quill;
        const selector = this.element.querySelector(".quill").id;
        const textarea = this.element.querySelector("textarea");

        const options = {
            placeholder: textarea.placeholder,
            readOnly: textarea.readOnly || textarea.matches(":disabled"),
            theme: "snow",
            modules: {
                toolbar: {
                    container: this.containerToolbar(),
                },
            },
        };

        // Dispatch the event for customization and installation of plugins
        document.dispatchEvent(
            new CustomEvent("orchid:quill", {
                detail: {
                    quill: quill,
                    options: options,
                },
            })
        );

        this.editor = new quill(`#${selector}`, options);

        const toolbar = this.editor.getModule("toolbar");
        if (toolbar) {
            toolbar.container.inert = !this.editor.isEnabled();

            if (!JSON.parse(this.data.get("base64"))) {
                toolbar.addHandler("image", () => {
                    if (this.editor.isEnabled()) this.selectLocalImage();
                });
            }

            const applyColor = (format, value) => {
                if (!this.editor.isEnabled()) return;

                this.editor.format(
                    format,
                    this.customColor(value),
                    Quill.sources.USER
                );
            };
            toolbar.addHandler("color", value => applyColor("color", value));
            toolbar.addHandler("background", value =>
                applyColor("background", value)
            );
        }

        let value = textarea.value;

        // set value
        this.editor.root.innerHTML = textarea.value = value;

        // save value
        this.editor.on("text-change", () => {
            // When usage this.editor.root.innerHtml "/n/r" has been lost
            textarea.value =
                this.element.querySelector(".ql-editor").innerHTML || "";
            textarea.dispatchEvent(new Event("change"));
        });
    }

    /**
     * Show dialog for custom color
     *
     * @param value
     */
    customColor = value => {
        return value === "custom-color"
            ? window.prompt(
                  "Enter Color Code (#c0ffee or rgba(255, 0, 0, 0.5))"
              )
            : value;
    };

    colors() {
        return [
            "#000000",
            "#e60000",
            "#ff9900",
            "#ffff00",
            "#008a00",
            "#0066cc",
            "#9933ff",
            "#ffffff",
            "#facccc",
            "#ffebcc",
            "#ffffcc",
            "#cce8cc",
            "#cce0f5",
            "#ebd6ff",
            "#bbbbbb",
            "#f06666",
            "#ffc266",
            "#ffff66",
            "#66b966",
            "#66a3e0",
            "#c285ff",
            "#888888",
            "#a10000",
            "#b26b00",
            "#b2b200",
            "#006100",
            "#0047b2",
            "#6b24b2",
            "#444444",
            "#5c0000",
            "#663d00",
            "#666600",
            "#003700",
            "#002966",
            "#3d1466",
            "custom-color",
        ];
    }

    containerToolbar() {
        const controlsGroup = {
            text: ["bold", "italic", "underline", "strike", "link", "clean"],
            quote: ["blockquote", "code-block"],
            color: [{ color: this.colors() }, { background: this.colors() }],
            header: [
                { header: "1" },
                { header: "2" },
                { header: "3" },
                { header: "4" },
                { header: "5" },
                { header: "6" },
            ],
            list: [{ list: "ordered" }, { list: "bullet" }],
            format: [{ indent: "-1" }, { indent: "+1" }, { align: [] }],
            media: ["image", "video"],
        };

        return JSON.parse(this.data.get("toolbar")).map(
            tool => controlsGroup[tool]
        );
    }

    /**
     * Step1. select local image
     *
     */
    selectLocalImage() {
        const input = document.createElement("input");
        input.setAttribute("type", "file");
        input.click();

        // Listen upload local image and save to server
        input.onchange = () => {
            const file = input.files[0];

            // file type is only image.
            if (/^image\//.test(file.type)) {
                this.saveToServer(file);
            } else {
                this.alert(
                    "Validation error",
                    "You could only upload images.",
                    "danger"
                );
                console.warn("You could only upload images.");
            }
        };
    }

    /**
     * Step2. save to server
     *
     * @param {File} file
     */
    saveToServer(file) {
        uploadFile(this.prefix("/files"), file, {
            field: "image",
            data: {
                group: this.data.get("groups"),
            },
        })
            .then(data => {
                this.insertToEditor(data.url);
            })
            .catch(error => {
                this.alert("Validation error", "Quill image upload failed");
                console.warn("quill image upload failed");
                console.warn(error);
            });
    }

    /**
     * Step3. insert image url to rich editor.
     *
     * @param {string} url
     */
    insertToEditor(url) {
        // push image url to rich editor.
        const range = this.editor.getSelection();
        this.editor.insertEmbed(range.index, "image", url);
    }
}
