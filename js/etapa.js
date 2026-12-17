/* ***************************************/
/*             LaVuelta2026              */
/*                etapa.js               */
/* ***************************************/
/*    DATOS ESTUDIANTE                   */
/* --------------------------------------*/
/*  Nombre y Apellidos: Enol Ruiz Barcala */
/*  Correo electrónico (uniovi): UO300619@uniovi.es */
/*  Grupo de laboratorio: 5              */
/* ***************************************/

class Etapa {
    constructor() {
        this.xml = null;

        document.querySelector("#archivoXML").addEventListener("change", function (evento) {
            this.cargarArchivo(evento.target.files);
        }.bind(this));
    }

    cargarArchivo(archivos) {
        const archivo = archivos[0];
        const lector = new FileReader();

        lector.onload = function () {
            this.xml = $.parseXML(lector.result);
            this.procesarXML();
        }.bind(this);

        lector.readAsText(archivo);
    }

    procesarXML() {
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();
        const cargadorKML = new CargadorKML();
        cargadorKML.leerArchivoKML();
        this.limpiarSelector();
    }

    formatearFecha(fecha) {
        return fecha.split("-").reverse().join("/");
    }

    formatearDuracion(duracion) {
        const partes = duracion.match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);
        let texto = "";

        if (partes[1]) {
            texto += partes[1] + " h ";
        }
        if (partes[2]) {
            texto += partes[2] + " min ";
        }
        if (partes[3]) {
            texto += partes[3] + " s";
        }

        return texto.trim();
    }

    formatearCoordenada(coordenada) {
        return "latitud " + coordenada.attr("latitud") + "º, longitud " + coordenada.attr("longitud") +
            "º, altitud " + coordenada.attr("altitud") + " m";
    }

    actualizarTitulo() {
        const numero = $("numeroE", this.xml).text();
        const salida = $("ciudadInicio", this.xml).text();
        const meta = $("ciudadFin", this.xml).text();
        const fecha = this.formatearFecha($("fecha", this.xml).text());

        document.querySelector("main > h2").textContent =
            "Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")";
    }

    generarInformacionGeneral() {
        const longitud = $("longitud", this.xml);
        const desnivel = $("desnivel", this.xml);

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Datos"));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Longitud: " + longitud.text() + " " + longitud.attr("unidad")));
        lista.append($("<li></li>").text("Desnivel positivo: " + desnivel.text() + " " + desnivel.attr("unidad")));
        lista.append($("<li></li>").text("Tiempo del ganador: " + this.formatearDuracion($("tiempoGanador", this.xml).text())));
        lista.append($("<li></li>").text("Coordenadas de la salida: " + this.formatearCoordenada($("origen > coordenada", this.xml))));
        lista.append($("<li></li>").text("Coordenadas de la meta: " + this.formatearCoordenada($("meta > coordenada", this.xml))));
        seccion.append(lista);

        seccion.append($("<h4></h4>").text("Referencias"));

        const referencias = $("<ul></ul>");
        $("referencia", this.xml).each(function (i, referencia) {
            const enlace = $("<a></a>").attr({
                href: $(referencia).attr("url"),
                title: $(referencia).text(),
                target: "_blank"
            }).text($(referencia).text());
            referencias.append($("<li></li>").append(enlace));
        });
        seccion.append(referencias);

        $("main").append(seccion);
    }

    generarClasificaciones() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Clasificaciones"));

        const clasificaciones = [
            { titulo: "Clasificación de la etapa", elementos: $("vencedores > persona", this.xml) },
            { titulo: "Clasificación general", elementos: $("clasificados > persona", this.xml) },
            { titulo: "Clasificación general por equipos", elementos: $("equipos > equipo", this.xml) }
        ];

        $.each(clasificaciones, function (i, clasificacion) {
            seccion.append($("<h4></h4>").text(clasificacion.titulo));

            const lista = $("<ol></ol>");
            clasificacion.elementos.each(function (j, elemento) {
                const diferencia = $(elemento).attr("diferencia");
                let texto = $(elemento).text();

                if (diferencia !== undefined) {
                    texto += " (+" + this.formatearDuracion(diferencia) + ")";
                }

                lista.append($("<li></li>").text(texto));
            }.bind(this));
            seccion.append(lista);
        }.bind(this));

        $("main").append(seccion);
    }

    generarMultimedia() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        $("imagen", this.xml).each(function (i, imagen) {
            seccion.append($("<img>").attr({
                src: $(imagen).attr("url"),
                alt: $(imagen).text()
            }));
        });

        $("video", this.xml).each(function (i, video) {
            seccion.append($("<p></p>").text($(video).text()));
            seccion.append($("<video></video>").attr("controls", "controls")
                .append($("<source>").attr({ src: $(video).attr("url"), type: "video/mp4" })));
        });

        $("podcast", this.xml).each(function (i, podcast) {
            seccion.append($("<p></p>").text($(podcast).text()));
            seccion.append($("<audio></audio>").attr("controls", "controls")
                .append($("<source>").attr({ src: $(podcast).attr("url"), type: "audio/mpeg" })));
        });

        $("main").append(seccion);
    }

    generarAltimetria() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        seccion.append($("<img>").attr({
            src: "xml/altimetria.svg",
            alt: "Gráfico de la altimetría de la etapa " + $("numeroE", this.xml).text()
        }));

        $("main").append(seccion);
    }

    limpiarSelector() {
        $("main > label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}

class CargadorKML {
    constructor() {
        this.ruta_kml = "xml/etapa.kml";
        this.xml = null;
        this.puntos_kml = [];
        this.salida = null;
    }

    leerArchivoKML() {
        fetch(this.ruta_kml)
            .then(function (respuesta) {
                return respuesta.text();
            })
            .then(function (contenido) {
                this.xml = $.parseXML(contenido);
                this.procesarArchivoKML();
                this.insertarCapaKML();
            }.bind(this));
    }

    convertirCoordenadas(texto) {
        const valores = texto.trim().split(",");
        return [parseFloat(valores[1]), parseFloat(valores[0])];
    }

    procesarArchivoKML() {
        const coordenadas = $("LineString > coordinates", this.xml).text().trim().split(/\s+/);

        this.puntos_kml = coordenadas.map(function (coordenada) {
            return this.convertirCoordenadas(coordenada);
        }.bind(this));

        $("Placemark", this.xml).each(function (i, marca) {
            if ($(marca).children("name").text().startsWith("Salida")) {
                this.salida = this.convertirCoordenadas($(marca).find("Point > coordinates").text());
            }
        }.bind(this));
    }

    insertarCapaKML() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Mapa dinámico"));

        const contenedor = $("<div></div>");
        seccion.append(contenedor);
        $("main").append(seccion);

        const mapa = L.map(contenedor.get(0)).setView(this.salida, 9);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; <a href=\"http://www.openstreetmap.org/copyright\">OpenStreetMap</a>"
        }).addTo(mapa);

        L.marker(this.salida, { alt: "Punto de salida de la etapa" }).addTo(mapa);

        L.polyline(this.puntos_kml, { color: "red" }).addTo(mapa);
    }
}

const etapa = new Etapa();
