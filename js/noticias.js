/* ***************************************/
/*             LaVuelta2026              */
/*              noticias.js              */
/* ***************************************/
/*    DATOS ESTUDIANTE                   */
/* --------------------------------------*/
/*  Nombre y Apellidos: Enol Ruiz Barcala */
/*  Correo electrónico (uniovi): UO300619@uniovi.es */
/*  Grupo de laboratorio: 5              */
/* ***************************************/

class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
    }

    buscar() {
        const parametros = new URLSearchParams({
            api_token: Noticias.API_KEY,
            search: this.busqueda,
            language: "es,en",
            sort: "published_at"
        });

        return fetch(this.url + "?" + parametros.toString())
            .then(function (respuesta) {
                if (!respuesta.ok) {
                    throw new Error("Error " + respuesta.status + " al consultar TheNewsApi");
                }
                return respuesta.json();
            });
    }

    procesarInformacion(json) {
        const noticias = [];

        $.each(json.data, function (i, noticia) {
            noticias.push({
                titular: noticia.title,
                entradilla: noticia.description !== "" ? noticia.description : noticia.snippet,
                enlace: noticia.url,
                fuente: noticia.source,
                idioma: noticia.language
            });
        });

        return noticias;
    }

    crearSeccion() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Noticias"));
        $("main").append(seccion);
        return seccion;
    }

    mostrarNoticias(noticias) {
        const seccion = this.crearSeccion();

        if (noticias.length === 0) {
            seccion.append($("<p></p>").text("No se han encontrado noticias sobre LaVuelta2026 y el XDS Astana Team."));
            return;
        }

        $.each(noticias, function (i, noticia) {
            const articulo = $("<article></article>").attr("lang", noticia.idioma);
            articulo.append($("<h4></h4>").text(noticia.titular));
            articulo.append($("<p></p>").text(noticia.entradilla));

            const enlace = $("<a></a>").attr({
                href: noticia.enlace,
                title: "Noticia completa en " + noticia.fuente
            }).text(noticia.fuente);
            articulo.append($("<p></p>").text("Fuente: ").append(enlace));

            seccion.append(articulo);
        });
    }

    mostrarError() {
        const seccion = this.crearSeccion();
        seccion.append($("<p></p>").text("No se han podido obtener las noticias."));
    }
}

Noticias.API_KEY = "aC7nSqzty03vERwXfuamoRUOeIFsx7JL6O623iu5";

const noticias = new Noticias("Vuelta + Astana");
noticias.buscar()
    .then(function (json) {
        noticias.mostrarNoticias(noticias.procesarInformacion(json));
    })
    .catch(function () {
        noticias.mostrarError();
    });
