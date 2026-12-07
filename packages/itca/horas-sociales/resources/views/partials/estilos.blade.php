{{-- Estilos del módulo. Se incluyen dentro de la sección, así funcionan también con la plantilla del profesor. --}}
<style>
/* Estilos del módulo de horas sociales.
   Idea de diseño: la del portal estudiantil de ITCA-FEPADE. Fondo blanco, rojo institucional como único
   acento, grises para bordes y encabezados, texto negro, esquinas rectas y nada de colores pastel.
   Todo vive bajo el contenedor .sse, para no afectar la página de la aplicación del profesor. */
.sse{
  --rojo:#a80012; --rojo-oscuro:#85000e; --sobre-rojo:#ffffff;
  --fondo:#ffffff; --gris-claro:#f5f5f5; --gris-medio:#e7e7e7; --linea:#dddddd; --linea-fuerte:#cccccc;
  --tinta:#222222; --gris:#666666; --crema:#fcf8e3;
  --ok:#3c763d; --aviso:#8a5300; --mal:#c62828;
  --radio:2px;
  --texto:"Helvetica Neue",Helvetica,Arial,sans-serif;
  --mono:Consolas,"Courier New",monospace;

  color-scheme:light;
  background:var(--fondo);color:var(--tinta);font:400 14px/1.5 var(--texto);
}
.sse,.sse *,.sse *::before,.sse *::after{box-sizing:border-box}
.sse h1,.sse h2,.sse h3{font-family:var(--texto);margin:0;text-wrap:balance;line-height:1.2;color:var(--tinta)}
.sse h1{font-size:28px;font-weight:400} .sse h2{font-size:17px;font-weight:600} .sse h3{font-size:15px;font-weight:700}
.sse p{margin:0}
.sse a{color:var(--rojo);text-decoration:underline}
.sse a:hover{color:var(--rojo-oscuro)}
.sse button,.sse input,.sse select,.sse textarea{font:inherit;color:inherit}
.sse :focus-visible{outline:2px solid var(--rojo);outline-offset:2px}
.sse [hidden]{display:none !important}
.sse .codigo{font:600 11px var(--mono);letter-spacing:.04em;color:var(--tinta);background:var(--gris-claro);border:1px solid var(--linea);padding:1px 6px;border-radius:var(--radio);white-space:nowrap}
.sse .gris{color:var(--gris)} .sse .num{font-variant-numeric:tabular-nums}
/* Utilidades (antes eran estilos en línea) */
.sse .sep-arriba-chico{margin-top:8px} .sse .sep-arriba{margin-top:12px} .sse .sep-arriba-grande{margin-top:16px}
.sse .sep-abajo{margin-bottom:12px}
.sse .sin-corte{white-space:nowrap} .sse .texto-chico{font-size:13px}
.sse .pila.junta,.sse .fila.junta{gap:6px} .sse .pila.media{gap:12px}
.sse .crece{flex:1 1 280px;min-width:0}
.sse .con-saltos{white-space:pre-line}
.sse .texto-aviso{color:var(--aviso)}
.sse table.angosta{max-width:520px}

/* Marco: menú lateral + contenido */
.sse .marco{display:grid;grid-template-columns:236px minmax(0,1fr);min-height:100vh}
.sse .marco>*,.sse .dos>*{min-width:0}
.sse .lateral{background:var(--fondo);border-right:1px solid var(--linea);border-top:4px solid var(--rojo);padding:18px 0;display:flex;flex-direction:column;gap:16px}
.sse .marca{display:flex;flex-direction:column;gap:2px;padding:0 16px 14px;border-bottom:1px solid var(--linea)}
.sse .marca b{font:700 18px var(--texto);color:var(--rojo)} .sse .marca span{font-size:12px;color:var(--gris)}
.sse .nav{display:flex;flex-direction:column}
.sse .nav a{display:flex;flex-direction:column;gap:1px;padding:9px 16px;border-left:4px solid transparent;text-decoration:none;color:var(--tinta)}
.sse .nav a small{font:400 11px var(--mono);color:var(--gris)}
.sse .nav a:hover{background:var(--gris-claro);color:var(--tinta)}
.sse .nav a[aria-current="page"]{background:var(--rojo);border-left-color:var(--rojo-oscuro);color:var(--sobre-rojo)}
.sse .nav a[aria-current="page"] small{color:var(--sobre-rojo)}
.sse .nav span.pendiente{display:flex;flex-direction:column;gap:1px;padding:9px 16px;border-left:4px solid transparent;color:var(--gris);opacity:.65;cursor:default}
.sse .nav span.pendiente small{font:400 11px var(--mono)}
.sse .quien{margin-top:auto;padding:12px 16px 0;border-top:1px solid var(--linea);display:flex;flex-direction:column;gap:8px;font-size:13px}
.sse .quien form{margin:0}
.sse .principal{padding:24px clamp(16px,4vw,44px) 60px;min-width:0}
.sse .cabecera{display:flex;flex-wrap:wrap;align-items:baseline;gap:10px 14px;margin-bottom:6px}
.sse .bajada{color:var(--gris);max-width:68ch;margin-bottom:20px}
.sse .pila{display:flex;flex-direction:column;gap:18px;max-width:1040px}

/* Tarjetas, como los paneles del portal */
.sse .hoja{background:var(--fondo);border:1px solid var(--linea);border-radius:var(--radio);padding:16px 18px}
.sse .hoja>header{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin-bottom:14px}
.sse .hoja>header:first-of-type{margin:-16px -18px 16px;padding:10px 18px;background:var(--gris-claro);border-bottom:1px solid var(--linea)}
.sse .hoja.pila>header:first-of-type{margin-bottom:0}
.sse .hoja h3{margin:18px 0 8px}

/* Formularios */
.sse .rejilla{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}
.sse .ancho{grid-column:1/-1}
.sse .campo{display:flex;flex-direction:column;gap:4px;min-width:0}
.sse .campo>span{font-size:13px;font-weight:700}
.sse .campo small{font-size:12px;color:var(--gris)}
.sse .campo .error,.sse small.error{color:var(--mal);font-weight:600}
.sse td small.error{display:block}
.sse small.comentario{color:var(--gris)}
.sse small.comentario.mal{color:var(--mal)}
.sse .casilla{align-items:flex-start;flex-wrap:nowrap}
.sse .casilla input{margin-top:4px}
.sse input,.sse select,.sse textarea{width:100%;background:var(--fondo);border:1px solid var(--linea-fuerte);border-radius:var(--radio);padding:7px 10px;min-height:36px}
.sse input:focus,.sse select:focus,.sse textarea:focus{border-color:var(--rojo)}
.sse textarea{min-height:76px;resize:vertical}
.sse input:disabled,.sse select:disabled,.sse textarea:disabled{background:var(--gris-claro);color:var(--gris)}
.sse input[type=checkbox],.sse input[type=radio]{width:auto;min-height:0;accent-color:var(--rojo)}
.sse input[type=file]{padding:6px}
.sse input.con-error,.sse select.con-error,.sse textarea.con-error{border-color:var(--mal)}
.sse .horario input{display:block;min-width:92px;padding:6px 8px;margin:2px 0}

/* Botones: principal rojo; secundario blanco con borde gris, como "Imprimir" del portal */
.sse .boton{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:1px solid var(--rojo);background:var(--rojo);color:var(--sobre-rojo);border-radius:var(--radio);padding:7px 14px;font-weight:600;cursor:pointer;text-decoration:none;min-height:36px}
.sse .boton:hover{background:var(--rojo-oscuro);border-color:var(--rojo-oscuro);color:var(--sobre-rojo)}
.sse .boton.suave{background:var(--fondo);color:var(--rojo)}
.sse .boton.suave:hover{background:var(--gris-claro);color:var(--rojo-oscuro)}
.sse .boton.plano{border-color:var(--linea-fuerte);background:var(--fondo);color:var(--tinta);font-weight:400}
.sse .boton.plano:hover{background:var(--gris-medio);color:var(--tinta)}
.sse .selector-proyecto{justify-content:space-between;flex-wrap:wrap} .sse .selector-proyecto select{width:auto;min-width:16rem}
.sse .boton.chico{padding:3px 10px;min-height:28px;font-size:13px}
.sse .boton:disabled{opacity:.5;cursor:not-allowed}
.sse .fila{display:flex;flex-wrap:wrap;gap:10px;align-items:center}

/* Estados: etiquetas rectangulares de color sólido */
.sse .pastilla{display:inline-flex;align-items:center;font-size:11px;font-weight:700;letter-spacing:.03em;text-transform:uppercase;padding:2px 7px;border-radius:var(--radio);white-space:nowrap;background:#6b6b6b;color:#ffffff;border:0}
.sse .pastilla.ok{background:var(--ok)}
.sse .pastilla.aviso{background:var(--aviso)}
.sse .pastilla.mal{background:var(--mal)}

/* Avisos: borde izquierdo de color sólido */
.sse .nota{border:1px solid var(--linea);border-left:4px solid #555555;background:var(--gris-claro);padding:10px 14px;border-radius:var(--radio);font-size:14px}
.sse .nota.aviso{border-left-color:var(--aviso);background:var(--fondo)}
.sse .nota.mal{border-left-color:var(--mal);background:var(--fondo)}
.sse .nota.ok{border-left-color:var(--ok);background:var(--fondo)}

/* Tablas, como "Consulta de notas" del portal */
.sse .desliza{overflow-x:auto}
.sse table{border-collapse:collapse;border:0;width:100%;font-size:13px}
.sse th,.sse td{text-align:left;padding:7px 9px;border:1px solid var(--linea);vertical-align:top}
.sse th{font-size:12px;font-weight:700;color:var(--tinta);background:var(--gris-claro);white-space:nowrap}
.sse td.num,.sse th.num{text-align:right}
.sse td.destacada{background:var(--crema)}
.sse tfoot td{font-weight:700;background:var(--crema)}
.sse td form{margin:0}

/* Mi avance */
.sse .cifras{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px}
.sse .cifra{display:flex;flex-direction:column;gap:2px}
.sse .cifra b{font:700 30px/1.1 var(--texto);font-variant-numeric:tabular-nums}
.sse .cifra span{font-size:13px;color:var(--gris)}
.sse .cifra b .de{font:inherit;color:var(--gris)}
.sse .barra{margin:18px 0 8px;display:flex;height:14px;overflow:hidden;background:var(--gris-claro);border:1px solid var(--linea-fuerte)}
.sse .barra i{display:block;height:100%}
.sse .barra .a{background:var(--rojo)}
.sse .barra .p{background:repeating-linear-gradient(135deg,var(--rojo) 0 4px,var(--fondo) 4px 8px)}
.sse .barra .v{background:var(--ok)}
.sse .leyenda{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:12.5px;color:var(--gris)}
.sse .leyenda i{display:inline-block;width:10px;height:10px;margin-right:5px;vertical-align:-1px;border:1px solid rgba(0,0,0,.15)}
.sse .leyenda i.a{background:var(--rojo)}
.sse .leyenda i.p{background:repeating-linear-gradient(135deg,var(--rojo) 0 3px,var(--fondo) 3px 6px)}
.sse .leyenda i.v{background:var(--ok)}
.sse .leyenda i.f{background:var(--gris-claro);border-color:var(--linea-fuerte)}
.sse .dos{display:grid;grid-template-columns:minmax(0,340px) minmax(0,1fr);gap:18px;align-items:start}
.sse .lista{margin:0;padding-left:20px;display:flex;flex-direction:column;gap:6px;max-width:70ch}

/* Pestañas */
.sse .pestanas{display:flex;gap:0;flex-wrap:wrap;border-bottom:1px solid var(--linea)}
.sse .pestanas button,.sse .pestanas a{border:1px solid transparent;border-bottom:0;background:transparent;border-radius:var(--radio) var(--radio) 0 0;padding:7px 14px;margin-bottom:-1px;cursor:pointer;text-decoration:none;color:var(--rojo)}
.sse .pestanas button:hover,.sse .pestanas a:hover{background:var(--gris-claro)}
.sse .pestanas button[aria-pressed="true"],.sse .pestanas a[aria-current="page"]{background:var(--fondo);border-color:var(--linea);color:var(--tinta);font-weight:600}

/* Días no hábiles y reglas */
.sse .dias-no-habiles{font-size:13px}
.sse .anio-reglas summary{cursor:pointer;font-weight:700;width:max-content}
.sse .dias-no-habiles summary{cursor:pointer;color:var(--rojo);width:max-content}
.sse .dias-no-habiles p{margin-top:8px}
.sse .dias-no-habiles ul{margin:4px 0 0;padding-left:18px;max-height:220px;overflow:auto;display:flex;flex-direction:column;gap:2px}
.sse .estado-acciones{display:flex;flex-direction:column;align-items:flex-start;gap:6px}

/* Ingreso */
.sse .ingreso{min-height:100vh;display:grid;place-items:center;padding:24px 16px;background:var(--gris-claro)}
.sse .ingreso h1{margin-top:10px}
.sse .ingreso .hoja{width:100%;max-width:400px;display:flex;flex-direction:column;gap:16px;border-top:4px solid var(--rojo)}
.sse .demo{display:flex;flex-direction:column;gap:8px;border-top:1px dashed var(--linea-fuerte);padding-top:14px;font-size:13px}

/* Vista del profesor (M6) */
.sse .resolver{display:flex;flex-direction:column;gap:6px;min-width:210px;max-width:320px;margin:0}
.sse .resolver input{min-height:30px;padding:4px 8px;font-size:13px}
.sse .resolver .error-resolver{color:var(--mal);font-size:12px;font-weight:600}
.sse .revision-item{justify-content:space-between;align-items:flex-start;padding:12px 0;border-top:1px solid var(--linea)}
.sse .revision-item:first-of-type{border-top:0;padding-top:0}
.sse .datos{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px 18px;margin:0}
.sse .datos div{min-width:0}
.sse .datos dt{font-size:12px;font-weight:700;color:var(--gris)}
.sse .datos dd{margin:0;overflow-wrap:anywhere}
.sse .buscar{max-width:420px}
.sse .buscar input{min-height:34px;flex:1 1 200px;width:auto}
.sse th.col-avance{min-width:120px}
.sse .barra.mini{height:10px;margin:5px 0 0}
.sse .paginas{justify-content:space-between;margin-top:12px;font-size:14px}

/* Aviso flotante (puede quedar fuera de .sse, por eso lleva colores fijos) */
#aviso-flotante{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);background:#222222;color:#ffffff;padding:9px 16px;border-radius:2px;font:14px "Helvetica Neue",Helvetica,Arial,sans-serif;max-width:calc(100% - 32px);opacity:0;pointer-events:none;transition:opacity .2s}
#aviso-flotante.ver{opacity:1}
@media (prefers-reduced-motion:reduce){#aviso-flotante{transition:none}}

/* Celular */
@media (max-width:860px){
  .sse .marco{grid-template-columns:minmax(0,1fr)}
  .sse .lateral{border-right:0;border-bottom:1px solid var(--linea);padding:12px 0 10px;gap:10px}
  .sse .marca{padding:0 16px 10px}
  .sse .nav{flex-direction:row;overflow-x:auto;gap:6px;padding:0 16px 4px}
  .sse .nav a,.sse .nav span.pendiente{flex:0 0 auto;border:1px solid var(--linea);border-radius:var(--radio);padding:6px 12px}
  .sse .nav span.pendiente{border-style:dashed}
  .sse .nav a[aria-current="page"]{border-color:var(--rojo)}
  .sse .quien{margin:0;padding:8px 16px 0;flex-direction:row;align-items:center;justify-content:space-between}
  .sse .principal{padding-top:20px}
  .sse .dos{grid-template-columns:minmax(0,1fr)}
  .sse h1{font-size:23px}
  .sse th,.sse td{padding:6px 7px}
  .sse .hoja{padding:14px 12px}
  .sse .hoja>header:first-of-type{margin:-14px -12px 14px;padding:10px 12px}
  .sse .hoja.pila>header:first-of-type{margin-bottom:0}
}
</style>
