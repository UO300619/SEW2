/* ***************************************/
/*             LaVuelta2026              */
/*               ciudad.js               */
/* ***************************************/
/*    DATOS ESTUDIANTE                   */
/* --------------------------------------*/
/*  Nombre y Apellidos: Enol Ruiz Barcala */
/*  Correo electrónico (uniovi): UO300619@uniovi.es */
/*  Grupo de laboratorio: 5              */
/* ***************************************/

class Ciudad {
    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
        this.poblacion = 0;
        this.latitud = 0;
        this.longitud = 0;
        this.altitud = 0;
    }

    rellenarAtributos(poblacion, latitud, longitud, altitud) {
        this.poblacion = poblacion;
        this.latitud = latitud;
        this.longitud = longitud;
        this.altitud = altitud;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return "<ul>" +
            "<li>Gentilicio: " + this.gentilicio + "</li>" +
            "<li>Población: " + this.poblacion + " habitantes</li>" +
            "</ul>";
    }

    escribeCoordenadas() {
        const parrafo = document.createElement("p");
        parrafo.textContent = "Coordenadas del centro de " + this.nombre +
            ": latitud " + this.latitud + "º, longitud " + this.longitud +
            "º, altitud " + this.altitud + " m";
        document.querySelector("main section:first-of-type").appendChild(parrafo);
    }

    getMeteorologia() {
        $.ajax({
            dataType: "xml",
            url: "https://api.openweathermap.org/data/2.5/weather",
            method: "GET",
            data: {
                lat: this.latitud,
                lon: this.longitud,
                mode: "xml",
                units: "metric",
                lang: "es",
                appid: Ciudad.API_KEY
            },
            success: function (xml) {
                this.procesarXML(xml);
                this.mostrarMeteorologia();
            }.bind(this),
            error: function () {
                const parrafo = $("<p>").text("No se ha podido obtener la información meteorológica de " + this.nombre + ".");
                $("main").append(parrafo);
            }.bind(this)
        });
    }

    procesarXML(xml) {
        this.meteorologia = {
            temperatura: $("temperature", xml).attr("value"),
            sensacionTermica: $("feels_like", xml).attr("value"),
            humedad: $("humidity", xml).attr("value"),
            presion: $("pressure", xml).attr("value"),
            velocidadViento: $("wind > speed", xml).attr("value"),
            direccionVientoGrados: $("wind > direction", xml).attr("value"),
            direccionVientoCodigo: $("wind > direction", xml).attr("code"),
            salidaSol: $("city > sun", xml).attr("rise"),
            puestaSol: $("city > sun", xml).attr("set"),
            descripcion: $("weather", xml).attr("value"),
            icono: $("weather", xml).attr("icon")
        };
    }

    formatearHora(horaUTC) {
        return new Date(horaUTC + "Z").toLocaleTimeString("es-ES", {
            hour: "2-digit",
            minute: "2-digit",
            timeZone: "Europe/Madrid"
        });
    }

    mostrarMeteorologia() {
        const datos = this.meteorologia;
        const hoy = new Date().toLocaleDateString("es-ES", {
            day: "2-digit",
            month: "2-digit",
            year: "numeric"
        });

        const seccion = $("<section>");
        seccion.append($("<h3>").text("El tiempo meteorológico hoy (" + hoy + ")"));

        seccion.append($("<img>").attr({
            src: "https://openweathermap.org/img/wn/" + datos.icono + "@2x.png",
            alt: "Icono del tiempo: " + datos.descripcion,
            width: 100,
            height: 100
        }));

        const lista = $("<ul>");
        lista.append($("<li>").text("Temperatura: " + datos.temperatura + " ºC"));
        lista.append($("<li>").text("Sensación térmica: " + datos.sensacionTermica + " ºC"));
        lista.append($("<li>").text("Humedad: " + datos.humedad + " %"));
        lista.append($("<li>").text("Presión atmosférica: " + datos.presion + " hPa"));
        lista.append($("<li>").text("Velocidad del viento: " + datos.velocidadViento + " m/s"));
        lista.append($("<li>").text("Dirección del viento: " + datos.direccionVientoGrados + "º (" + datos.direccionVientoCodigo + ")"));
        lista.append($("<li>").text("Salida del sol: " + this.formatearHora(datos.salidaSol)));
        lista.append($("<li>").text("Puesta del sol: " + this.formatearHora(datos.puestaSol)));
        seccion.append(lista);

        $("main").append(seccion);
    }
}

Ciudad.API_KEY = "f1bbf8963feffacc0e3422c36fbc0e4d";

const falset = new Ciudad("Falset", "España", "Falsetano/a");
falset.rellenarAtributos(2890, 41.1458, 0.8203, 350);

const seccion = document.createElement("section");
const encabezado = document.createElement("h3");
encabezado.textContent = falset.getCiudad() + " (" + falset.getPais() + ")";
seccion.appendChild(encabezado);
seccion.insertAdjacentHTML("beforeend", falset.getInformacionSecundaria());

document.querySelector("main > h2").insertAdjacentElement("afterend", seccion);

falset.escribeCoordenadas();

falset.getMeteorologia();
