<main id="display-main-content">

    <section>
        <!-- Webview Checker -->
        <div id="wv-debug" style="position:relative; top:10px; left:10px; z-index:99999; background:black; color:white; padding:12px; font-size:20px; font-family:monospace;"></div>

        <script>
            const ua = navigator.userAgent;
            // Matches "Chrome/114.0.5735.196" which corresponds to the Android System WebView version
            const match = ua.match(/Chrome\/([\d.]+)/);
            const webviewVersion = match ? match[1] : "Unknown";
            const sizes = {
                width: window.innerWidth,
                height: window.innerHeight,
                dpr: window.devicePixelRatio
            };
            document.getElementById("wv-debug").innerText =
                `WebView Version: ${webviewVersion}\nFull UA: ${ua}\n` +
                `Sizes - \ninnerWidth: ${sizes.width}\ninnerHeight: ${sizes.height}\n dpr: ${sizes.dpr}`;
        </script>


        <div class="">
            <h2>Color Checker</h2>
            <div style="background-color: #F5EBD8; display: block; padding: 2rem; width: 200px; height: 200px;">HPS IVORY 2</div>
            <div style="background-color: #EFE0C5; display: block; padding: 2rem; width: 200px; height: 200px;">HPS IVORY 3</div>

        </div>
    </section>
</main>
