<script>
function storesSignaturePad() {
    return {
        drawing: false,
        hasInk: false,
        data: '',
        context() {
            const context = this.$refs.pad.getContext('2d');
            context.lineWidth = 2;
            context.lineCap = 'round';
            context.strokeStyle = '#111827';
            return context;
        },
        point(event) {
            const rect = this.$refs.pad.getBoundingClientRect();
            return {
                x: (event.clientX - rect.left) * (this.$refs.pad.width / rect.width),
                y: (event.clientY - rect.top) * (this.$refs.pad.height / rect.height),
            };
        },
        start(event) {
            this.drawing = true;
            const point = this.point(event);
            const context = this.context();
            context.beginPath();
            context.moveTo(point.x, point.y);
        },
        draw(event) {
            if (!this.drawing) return;
            const point = this.point(event);
            const context = this.context();
            context.lineTo(point.x, point.y);
            context.stroke();
            this.hasInk = true;
        },
        stop() {
            this.drawing = false;
        },
        clear() {
            this.context().clearRect(
                0,
                0,
                this.$refs.pad.width,
                this.$refs.pad.height
            );
            this.data = '';
            this.hasInk = false;
        },
        capture(event) {
            if (!this.hasInk) {
                event.preventDefault();
                alert('Draw the required signature before submitting.');
                return;
            }
            this.data = this.$refs.pad.toDataURL('image/png');
            if (!this.data || this.data.length < 200) {
                event.preventDefault();
                alert('Draw the required signature before submitting.');
            }
        },
    };
}
</script>
