@assets
<script>
    function imageCropper(config) {
        return {
            isCropping: false,
            isUploading: false,
            cropper: null,
            selectedFile: null,
            targetProperty: config.target,
            aspectRatio: config.ratio || 1,
            outputWidth: config.width || 1000,

            fileChosen(event) {
                this.selectedFile = event.target.files[0];
                if (this.selectedFile) {
                    let reader = new FileReader();
                    reader.onload = (e) => {
                        if (this.$refs.cropImage) {
                            this.$refs.cropImage.src = e.target.result;
                            this.isCropping = true;

                            if (this.cropper) {
                                this.cropper.destroy();
                            }

                            this.$nextTick(() => {
                                this.cropper = new Cropper(this.$refs.cropImage, {
                                    aspectRatio: this.aspectRatio,
                                    viewMode: 1,
                                    autoCropArea: 1,
                                });
                            });
                        }
                    };
                    reader.readAsDataURL(this.selectedFile);
                }
            },

            cropAndUpload() {
                if (this.cropper) {
                    this.isUploading = true;
                    this.cropper.getCroppedCanvas({
                        width: this.outputWidth,
                    }).toBlob((blob) => {
                        const file = new File([blob], 'cropped-image.jpg', { type: 'image/jpeg' });
                        this.$wire.upload(this.targetProperty, file, () => {
                            this.isUploading = false;
                            this.cancelCrop();
                        }, () => {
                            this.isUploading = false;
                            alert('Upload failed');
                        });
                    }, 'image/jpeg', 0.85);
                }
            },

            uploadOriginal() {
                if (this.selectedFile) {
                    this.isUploading = true;
                    this.$wire.upload(this.targetProperty, this.selectedFile, () => {
                        this.isUploading = false;
                        this.cancelCrop();
                    }, () => {
                        this.isUploading = false;
                        alert('Upload failed');
                    });
                }
            },

            cancelCrop() {
                this.isCropping = false;
                if (this.cropper) {
                    this.cropper.destroy();
                    this.cropper = null;
                }
                this.selectedFile = null;
                if (this.$refs.fileInput) {
                    this.$refs.fileInput.value = '';
                }
            }
        };
    }
</script>
@endassets
