/* ***************************************/
/*             LaVuelta2026              */
/*              buscador.js              */
/* ***************************************/
/*    DATOS ESTUDIANTE                   */
/* --------------------------------------*/
/*  Nombre y Apellidos: Enol Ruiz Barcala */
/*  Correo electrónico (uniovi): UO300619@uniovi.es */
/*  Grupo de laboratorio: 5              */
/* ***************************************/

class Buscador {
    constructor() {
        this.lupa = document.querySelector("search > label > img");
        this.campo = document.querySelector("search > input");

        this.lupa.addEventListener("click", this.buscar.bind(this));

        this.campo.addEventListener("keypress", function (evento) {
            if (evento.key === "Enter") {
                this.buscar();
            }
        }.bind(this));
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const texto_buscar = this.campo.value;

        if (texto_buscar !== "") {
            const regexp = new RegExp(texto_buscar, "gi");

            const treeWalker = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);

            let node = treeWalker.nextNode();

            while (node) {
                regexp.lastIndex = 0;
                if (regexp.test(node.textContent)) {
                    resultados.push(node);
                }
                node = treeWalker.nextNode();
            }

            resultados.forEach(function (node) {
                const partes = node.textContent.split(new RegExp(`(${texto_buscar})`, 'gi'));
                node.replaceWith(...partes.map((parte, indice) => {
                    if (indice % 2 === 0) return document.createTextNode(parte);
                    const marca = document.createElement('mark');
                    marca.textContent = parte;
                    return marca;
                }));
            });
        }
    }

    limpiar_busqueda() {
        const marcas = document.querySelectorAll("mark");

        marcas.forEach(function (marca) {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });

        document.body.normalize();
    }
}

const buscador = new Buscador();
