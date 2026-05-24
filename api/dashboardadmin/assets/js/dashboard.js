// =============================================
// CONFIGURACIÓN GLOBAL Y SONIDOS
// =============================================
const successSound = new Audio("/TF/api/dashboardadmin/assets/sound/correctamente.mp3")
const errorSound = new Audio("/TF/api/dashboardadmin/assets/sound/error.mp3")

// orden de notificaciones
const notificationQueue = []
const isNotificationActive = false

// =============================================
// SISTEMA DE NOTIFICACIONES
// =============================================

const notificationSystem = {
  isVisible: false,
  timeout: null,

  show(title, message, type = "success", duration = 5000) {
    this.createNotificationElements();
    if (this.isVisible) this.hide();

    const notification = document.getElementById("notification");
    const titleEl = document.getElementById("notification-title");
    const messageEl = document.getElementById("notification-message");
    const iconEl = document.getElementById("notification-icon");

    if (!notification || !titleEl || !messageEl || !iconEl) {
      console.warn("Elementos no encontrados, usando fallback");
      this.showFallbackNotification(title, message, type);
      return;
    }

    titleEl.textContent = title;
    messageEl.textContent = message;

    const config = {
      success: { icon: "fas fa-check-circle text-emerald-500", containerClass: "border-emerald-500", sound: "correctamente.mp3" },
      error: { icon: "fas fa-exclamation-circle text-red-500", containerClass: "border-red-500", sound: "error.mp3" },
      warning: { icon: "fas fa-exclamation-triangle text-yellow-500", containerClass: "border-yellow-500", sound: "error.mp3" },
      info: { icon: "fas fa-info-circle text-blue-500", containerClass: "border-blue-500", sound: "correctamente.mp3" },
      deleted: { icon: "fas fa-trash-alt text-gray-500", containerClass: "border-gray-500", sound: "error.mp3" }
    };

    const { icon, containerClass, sound } = config[type] || config.success;
    iconEl.className = `${icon} text-xl`;
    notification.querySelector("div").className = `bg-white dark:bg-gray-800 rounded-lg shadow-lg border-l-4 ${containerClass} p-4`;

    if (sound) new Audio(`assets/sound/${sound}`).play().catch(e => console.log("Error de sonido:", e));

    notification.classList.remove("hidden", "translate-y-[-100%]");
    notification.classList.add("translate-y-0");
    this.isVisible = true;

    if (duration > 0) this.timeout = setTimeout(() => this.hide(), duration);
  },

  hide() {
    const notification = document.getElementById("notification");
    if (!notification) return;

    notification.classList.remove("translate-y-0");
    notification.classList.add("translate-y-[-100%]");

    setTimeout(() => {
      notification.classList.add("hidden");
      this.isVisible = false;
    }, 300);

    if (this.timeout) {
      clearTimeout(this.timeout);
      this.timeout = null;
    }
  },

  createNotificationElements() {
    if (!document.getElementById("notification")) {
      const notification = document.createElement("div");
      notification.id = "notification";
      notification.className = "fixed top-4 right-4 z-50 transform translate-y-[-100%] transition-transform duration-300 hidden";
      notification.innerHTML = `...`; // HTML acortado
      document.body.appendChild(notification);
    }
  },

  showFallbackNotification(title, message, type) {
    const emojis = { success: "✅", error: "❌", warning: "⚠️", info: "ℹ️", deleted: "🗑️" };
    alert(`${emojis[type] || "ℹ️"} ${title}\n\n${message}`);
  }
};
// Función global para mostrar notificaciones (mantener compatibilidad)
function showNotification(title, message, type = "success", options = {}) {
  const duration = options.timeout !== undefined ? options.timeout : 5000
  notificationSystem.show(title, message, type, duration)
}

// Función global para ocultar notificaciones
function hideNotification() {
  notificationSystem.hide()
}

// =============================================
// SISTEMA DE REGISTRO DE ACTIVIDADES
// =============================================

let ultimaActividad = { tipo: null, accion: null, elementoId: null, timestamp: 0 }

function registrarActividad(tipo, accion, detalles = {}, elementoId = null, seccion = null) {
  const accionesValidas = [
    "Creación", "Edición", "Eliminación", "Guardado", "Búsqueda realizada",
    "Navegación a sección", "Inicio de sesión", "Visualización", "Exportación de historial"
  ]

  // Validaciones rápidas
  if (!accionesValidas.some(a => accion.includes(a))) return
  const ahora = Date.now()
  if (tipo === ultimaActividad.tipo && accion === ultimaActividad.accion && 
      elementoId === ultimaActividad.elementoId && ahora - ultimaActividad.timestamp < 3000) return

  ultimaActividad = { tipo, accion, elementoId, timestamp: ahora }

  try {
    // Obtener actividades existentes
    let actividades = []
    try {
      actividades = JSON.parse(localStorage.getItem("actividades")) || []
      if (!Array.isArray(actividades)) actividades = []
    } catch (e) {
      console.error("Error parseando actividades:", e)
      actividades = []
    }

    // Añadir nueva actividad
    actividades.unshift({
      id: ahora,
      fecha: new Date().toISOString(),
      tipo: tipo || "Desconocido",
      accion: accion || "Acción no especificada",
      detalles,
      usuario: "Admin",
      elementoId,
      seccion,
      esClickeable: elementoId !== null
    })

    // Limitar historial
    localStorage.setItem("actividades", JSON.stringify(actividades.slice(0, 500)))
    return actividades[0]
  } catch (e) {
    console.error("Error registrando actividad:", e)
    return null
  }
}
// =============================================
// SISTEMA DE NAVEGACIÓN AJAX
// =============================================

let isNavigating = false

function showLoadingState() {
  // Crear un overlay de carga más sutil
  const existingOverlay = document.getElementById("loading-overlay")
  if (existingOverlay) {
    existingOverlay.remove()
  }

  const overlay = document.createElement("div")
  overlay.id = "loading-overlay"
  overlay.className = "fixed inset-0 bg-black bg-opacity-20 flex items-center justify-center z-40"
  overlay.innerHTML = `
    <div class="bg-white dark:bg-gray-800 rounded-lg p-4 shadow-lg">
      <div class="flex items-center space-x-3">
        <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-emerald-500"></div>
        <span class="text-gray-700 dark:text-gray-300">Cargando...</span>
      </div>
    </div>
  `

  document.body.appendChild(overlay)

  // Remover automáticamente después de un tiempo máximo
  setTimeout(() => {
    if (overlay && overlay.parentNode) {
      overlay.remove()
    }
  }, 1000)
}

function updateActiveNavigation(section) {
  // Actualizar navegación del sidebar
  document.querySelectorAll("#sidebar nav a").forEach((link) => {
    link.classList.remove("bg-emerald-100", "text-emerald-800", "dark:bg-emerald-900/30", "dark:text-emerald-200")
    link.classList.add("text-gray-600", "hover:bg-gray-100", "dark:text-gray-300", "dark:hover:bg-gray-700")

    const icon = link.querySelector("i")
    if (icon) {
      icon.classList.remove("text-emerald-600", "dark:text-emerald-400")
      icon.classList.add("text-gray-500", "dark:text-gray-400")
    }
  })

  // Activar el enlace actual
  const activeLink = document.querySelector(`#sidebar nav a[href="?section=${section}"]`)
  if (activeLink) {
    activeLink.classList.add("bg-emerald-100", "text-emerald-800", "dark:bg-emerald-900/30", "dark:text-emerald-200")
    activeLink.classList.remove("text-gray-600", "hover:bg-gray-100", "dark:text-gray-300", "dark:hover:bg-gray-700")

    const icon = activeLink.querySelector("i")
    if (icon) {
      icon.classList.add("text-emerald-600", "dark:text-emerald-400")
      icon.classList.remove("text-gray-500", "dark:text-gray-400")
    }
  }

  // Actualizar navegación móvil
  document.querySelectorAll("#mobile-menu a").forEach((link) => {
    link.classList.remove("bg-emerald-100", "text-emerald-800", "dark:bg-emerald-900/30", "dark:text-emerald-200")
    link.classList.add("text-gray-600", "hover:bg-gray-100", "dark:text-gray-300", "dark:hover:bg-gray-700")
  })

  const activeMobileLink = document.querySelector(`#mobile-menu a[href="?section=${section}"]`)
  if (activeMobileLink) {
    activeMobileLink.classList.add(
      "bg-emerald-100",
      "text-emerald-800",
      "dark:bg-emerald-900/30",
      "dark:text-emerald-200",
    )
    activeMobileLink.classList.remove(
      "text-gray-600",
      "hover:bg-gray-100",
      "dark:text-gray-300",
      "dark:hover:bg-gray-700",
    )
  }
}

function updateSectionActions(section) {
  const searchWrapper = document.getElementById("dashboardSearchWrapper");
  if (searchWrapper) {
    searchWrapper.classList.toggle("hidden", section !== "dashboard");
  }

  const sectionActions = document.getElementById("section-actions");
  if (sectionActions) {
    // Mostrar u ocultar todo el contenedor de acciones
    sectionActions.classList.toggle("hidden", section !== "dashboard");

    const reportLink = sectionActions.querySelector('a[href*="generar_reporte.php"]');
    if (reportLink) {
      reportLink.onclick = function (e) {
        e.preventDefault();
        window.location.href = `http://localhost/TF/api/clie-contacto/generar_reporte.php?section=${section}`;
      };
    }
  }
}

function generarReporte(section) {
    fetch(`http://localhost/TF/api/clie-contacto/generar_reporte.php?section=${section}`)
        .then(response => {
            if (!response.ok) throw new Error('Error en la descarga');
            return response.blob();
        })
        .then(blob => {
            // Crear enlace temporal para descarga
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `reporte_${section}.xlsx`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            a.remove();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Ocurrió un error al generar el reporte');
        });
}

async function loadSectionContent(section) {
  if (isNavigating) return
  isNavigating = true

  try {
    // Mostrar indicador de carga brevemente
    showLoadingState()

    // Simular un pequeño delay para mejor UX
    await new Promise((resolve) => setTimeout(resolve, 200))

    // Ocultar todas las secciones
    const allSections = document.querySelectorAll('[id$="-container"]')
    allSections.forEach((sectionEl) => {
      sectionEl.classList.add("hidden")
    })

    // Mostrar la sección solicitada
    const targetSection = document.getElementById(`${section}-container`)
    if (targetSection) {
      targetSection.classList.remove("hidden")

      // Actualizar navegación activa
      updateActiveNavigation(section)

      // Actualizar acciones de sección
      updateSectionActions(section)

      // Reinicializar componentes necesarios
      setTimeout(() => {
        setupAllTables()
       // initializeDropzones()
      }, 100)

      // Registrar actividad
      registrarActividad(
        "Navegación",
        "Navegación a sección",
        {
          Sección: section,
          Método: "Cliente",
          Timestamp: new Date().toLocaleString(),
        },
        null,
        section,
      )
    } else {
      console.warn(`Sección ${section} no encontrada`)
      // Mostrar dashboard por defecto
      const dashboardSection = document.getElementById("dashboard-container")
      if (dashboardSection) {
        dashboardSection.classList.remove("hidden")
      }
    }
  } catch (error) {
    console.error("Error al cargar sección:", error)
    // En caso de error, mostrar la sección sin problemas
    const targetSection = document.getElementById(`${section}-container`)
    if (targetSection) {
      targetSection.classList.remove("hidden")
    }
  } finally {
    isNavigating = false
  }
}

// =============================================
// INICIALIZACIÓN Y CONFIGURACIÓN
// =============================================

document.addEventListener("DOMContentLoaded", () => {
  // Crear elementos de notificación si no existen
  notificationSystem.createNotificationElements()

  // Interceptar clics en navegación para usar AJAX
  document.addEventListener("click", (e) => {
    const link = e.target.closest('a[href*="?section="]')
    if (link && !e.ctrlKey && !e.metaKey) {
      e.preventDefault()
      const url = new URL(link.href)
      const section = url.searchParams.get("section")
      if (section) {
        navigateTo(section)
      }
    }
  })

  // Verificar parámetros de URL para mostrar notificaciones
  const urlParams = new URLSearchParams(window.location.search)
  const status = urlParams.get("status")
  const action = urlParams.get("action")
  const message = urlParams.get("message")
  if (status) {
    setTimeout(() => {
      let title = "Notificación"
      let msg = message || "Operación completada"
      let type = status

      switch (status) {
        case "success":
          if (action === "create") {
            title = "¡Éxito!"
            msg = "Elemento creado correctamente"
          } else if (action === "update") {
            title = "¡Actualizado!"
            msg = "Cambios guardados correctamente"
          } else if (action === "delete") {
            title = "¡Eliminado!"
            msg = "Elemento eliminado correctamente"
            type = "deleted"
          } else {
            title = "¡Éxito!"
            msg = message || "Operación completada exitosamente"
          }
          break
        case "error":
          title = "Error"
          msg = message || "Ocurrió un error al procesar la solicitud"
          break
        case "warning":
          title = "Advertencia"
          msg = message || "Complete todos los campos requeridos"
          break
        default:
          title = "Información"
          msg = message || "Operación completada"
          type = "info"
      }

      notificationSystem.show(title, msg, type)

      // Limpiar parámetros de URL después de mostrar la notificación
      const newUrl =
        window.location.pathname +
        window.location.search
          .replace(/[?&](status|action|message)=[^&]*/g, "")
          .replace(/^&/, "?")
          .replace(/^\?$/, "")

      window.history.replaceState({}, "", newUrl)
    }, 500)
  }

  // Por ahora no, (checkDarkModePreference())

  // Configurar la búsqueda de actividades
  document.getElementById("actividad-search").addEventListener("input", (e) => {
    const filtro =
      document
        .querySelector("#modal-actividad button.bg-emerald-100")
        ?.getAttribute("onclick")
        ?.match(/'([^']+)'/)?.[1] || "todas"
    filtrarActividades(filtro, e.target.value)
  })

  // Registrar actividad de inicio de sesión (solo una vez)
  registrarActividad("Sistema", "Inicio de sesión", {
    Navegador: navigator.userAgent.split(" ")[0],
    Pantalla: `${window.screen.width}x${window.screen.height}`,
  })

  // Configurar búsqueda global con debounce
  setupGlobalSearch()

  // Configurar formularios para registrar actividades reales
  setupFormSubmissionTracking()

  // Inicializar dropzones
  initializeDropzones()

  // Configurar tablas
  setupAllTables()
})

// =============================================
// CONFIGURACIÓN DE BÚSQUEDA
// =============================================

function setupGlobalSearch() {
  const searchInput = document.getElementById("search")
  const resultsContainer = document.getElementById("search-results")
  let searchTimeout
  let lastSearchTerm = ""

  if (!searchInput || !resultsContainer) return

  searchInput.addEventListener("input", (e) => {
    const searchTerm = e.target.value.toLowerCase().trim()

    // Limpiar timeout anterior
    if (searchTimeout) {
      clearTimeout(searchTimeout)
    }

    if (searchTerm.length < 2) {
      resultsContainer.classList.add("hidden")
      return
    }

    // Debounce de 500ms para evitar búsquedas excesivas
    searchTimeout = setTimeout(() => {
      if (searchTerm !== lastSearchTerm && searchTerm.length >= 2) {
        performSearch(searchTerm)
        lastSearchTerm = searchTerm

        // Registrar búsqueda solo si es diferente y tiene al menos 3 caracteres
        if (searchTerm.length >= 3) {
          registrarActividad("Búsqueda", "Búsqueda realizada", {
            Término: searchTerm,
            Longitud: searchTerm.length,
          })
        }
      }
    }, 500)
  })

  // Cerrar resultados al hacer clic fuera
  document.addEventListener("click", (e) => {
    if (!searchInput.contains(e.target) && !resultsContainer.contains(e.target)) {
      resultsContainer.classList.add("hidden")
    }
  })
}

function performSearch(searchTerm) {
  const resultsContainer = document.getElementById("search-results")
  const results = []

  // Buscar en proyectos
  document.querySelectorAll("#proyectos-container tbody tr").forEach((row) => {
    const id = row.getAttribute("data-id")
    const nombre = row.querySelector("td:nth-child(2)")?.textContent.toLowerCase() || ""

    if (nombre.includes(searchTerm) || id.includes(searchTerm)) {
      results.push({
        type: "Proyecto",
        id: id,
        name: nombre,
        details: "ID: " + id,
      })
    }
  })

  // Buscar en categorías
  document.querySelectorAll("#categorias-container tbody tr").forEach((row) => {
    const id = row.getAttribute("data-id")
    const nombre = row.querySelector("td:nth-child(2)")?.textContent.toLowerCase() || ""
    const proyecto = row.querySelector("td:nth-child(3)")?.textContent.toLowerCase() || ""

    if (nombre.includes(searchTerm) || proyecto.includes(searchTerm) || id.includes(searchTerm)) {
      results.push({
        type: "Categoría",
        id: id,
        name: nombre,
        details: "Proyecto: " + proyecto,
      })
    }
  })

  // Buscar en propiedades
  document.querySelectorAll("#propiedades-container tbody tr").forEach((row) => {
    const id = row.getAttribute("data-id")
    const nombre = row.querySelector("td:nth-child(3)")?.textContent.toLowerCase() || ""
    const ubicacion = row.querySelector("td:nth-child(4)")?.textContent.toLowerCase() || ""
    const tipo = row.querySelector("td:nth-child(2) span")?.textContent.toLowerCase() || ""
    const operacion = row.querySelector("td:nth-child(6) span")?.textContent.toLowerCase() || ""
    const precio = row.querySelector("td:nth-child(5)")?.textContent.toLowerCase() || ""

    if (
      nombre.includes(searchTerm) ||
      ubicacion.includes(searchTerm) ||
      tipo.includes(searchTerm) ||
      operacion.includes(searchTerm) ||
      precio.includes(searchTerm) ||
      id.includes(searchTerm)
    ) {
      results.push({
        type: "Propiedad",
        id: id,
        name: nombre,
        details: tipo + " en " + ubicacion + " - " + operacion,
      })
    }
  })

  // Buscar en asesores
  document.querySelectorAll("#asesores-container tbody tr").forEach((row) => {
    const id = row.getAttribute("data-id")
    const nombre = row.querySelector("td:nth-child(2)")?.textContent.toLowerCase() || ""
    const cargo = row.querySelector("td:nth-child(3)")?.textContent.toLowerCase() || ""
    const telefono = row.querySelector("td:nth-child(4)")?.textContent.toLowerCase() || ""

    if (
      nombre.includes(searchTerm) ||
      cargo.includes(searchTerm) ||
      telefono.includes(searchTerm) ||
      id.includes(searchTerm)
    ) {
      results.push({
        type: "Asesor",
        id: id,
        name: nombre,
        details: cargo + " - Tel: " + telefono,
      })
    }
  })

  // Buscar en clientes
  document.querySelectorAll("#clientes-container tbody tr").forEach((row) => {
    const id = row.getAttribute("data-id")
    const nombre = row.querySelector("td:nth-child(2)")?.textContent.toLowerCase() || ""
    const dni = row.querySelector("td:nth-child(3)")?.textContent.toLowerCase() || ""
    const telefono = row.querySelector("td:nth-child(4)")?.textContent.toLowerCase() || ""
    const correo = row.querySelector("td:nth-child(5)")?.textContent.toLowerCase() || ""

    if (
      nombre.includes(searchTerm) ||
      dni.includes(searchTerm) ||
      telefono.includes(searchTerm) ||
      correo.includes(searchTerm) ||
      id.includes(searchTerm)
    ) {
      results.push({
        type: "Cliente",
        id: id,
        name: nombre,
        details: "DNI: " + dni + " - Tel: " + telefono + " - " + correo,
      })
    }
  })

  displaySearchResults(results, resultsContainer)
}

function displaySearchResults(results, container) {
  if (results.length > 0) {
    let html = ""
    results.forEach((item) => {
      html += `
        <div class="p-3 hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-600 cursor-pointer" 
             onclick="navigateToResult('${item.type}', ${item.id})">
          <div class="font-medium text-emerald-600 dark:text-emerald-400">${item.type}</div>
          <div class="font-semibold dark:text-white">${item.name}</div>
          <div class="text-sm text-gray-500 dark:text-gray-400">${item.details}</div>
        </div>
      `
    })
    container.innerHTML = html
    container.classList.remove("hidden")
  } else {
    container.innerHTML = '<div class="p-3 text-gray-500 dark:text-gray-400">No se encontraron resultados</div>'
    container.classList.remove("hidden")
  }
}

function navigateToResult(type, id) {
  document.getElementById("search").value = ""
  document.getElementById("search-results").classList.add("hidden")

  const sectionMap = {
    Cliente: "clientes",
    Proyecto: "proyectos",
    Categoría: "categorias",
    Propiedad: "propiedades",
    Asesor: "asesores",
  }

  const section = sectionMap[type]
  if (section) {
    registrarActividad(
      "Navegación",
      "Navegación a sección",
      {
        Tipo: type,
        ID: id,
        Sección: section,
        Origen: "Búsqueda",
      },
      id,
      section,
    )

    navigateTo(section)

    setTimeout(() => {
      const row = document.querySelector(`#${section}-container [data-id="${id}"]`)
      if (row) {
        row.scrollIntoView({ behavior: "smooth", block: "center" })
        highlightElement(row)
      }
    }, 500)
  }
}

// =============================================
// CONFIGURACIÓN DE FORMULARIOS
// =============================================

function setupFormSubmissionTracking() {
  const forms = [
    { id: "form-proyecto", type: "Proyecto" },
    { id: "form-categoria", type: "Categoría" },
    { id: "form-propiedad", type: "Propiedad" },
    { id: "form-asesor", type: "Asesor" },
  ]

  forms.forEach((formConfig) => {
    const form = document.getElementById(formConfig.id)
    if (form) {
      form.addEventListener("submit", (e) => {
        const formData = new FormData(form)
        const id = formData.get("id")
        const nombre = formData.get("nombre") || "Sin nombre"

        const accion = id ? "Edición" : "Creación"

        registrarActividad(
          formConfig.type,
          accion,
          {
            ID: id || "Nuevo",
            Nombre: nombre,
            Timestamp: new Date().toLocaleString(),
          },
          id,
          formConfig.type.toLowerCase() + "s",
        )

        // Mostrar notificación de procesamiento
        notificationSystem.show(
          "Procesando...",
          `${accion === "Creación" ? "Creando" : "Actualizando"} ${formConfig.type.toLowerCase()}...`,
          "info",
          2000,
        )
      })
    }
  })
}

// =============================================
// FUNCIONES DE NAVEGACIÓN
// =============================================

function navigateTo(section) {
  const currentSection = new URLSearchParams(window.location.search).get("section") || "dashboard"

  if (currentSection !== section) {
    // Actualizar URL sin recargar la página
    const newUrl = `${window.location.pathname}?section=${section}`
    window.history.pushState({ section }, "", newUrl)

    // Cargar contenido via AJAX
    loadSectionContent(section)
  }
}

function toggleSidebar() {
  const sidebar = document.getElementById("sidebar")
  sidebar.classList.toggle("-translate-x-full")
  document.body.classList.toggle("overflow-hidden", !sidebar.classList.contains("-translate-x-full"))
}

function closeSidebar() {
  const sidebar = document.getElementById("sidebar")
  sidebar.classList.add("-translate-x-full")
  document.body.classList.remove("overflow-hidden")
}

function toggleMobileMenu() {
  const mobileMenu = document.getElementById("mobile-menu")
  const icon = document.getElementById("menu-icon")

  mobileMenu.classList.toggle("hidden")
  icon.classList.toggle("fa-bars")
  icon.classList.toggle("fa-times")
  document.body.classList.toggle("overflow-hidden", !mobileMenu.classList.contains("hidden"))
  closeSidebar()
}

// Manejar navegación del navegador (botones atrás/adelante)
window.addEventListener("popstate", (e) => {
  const section = e.state?.section || new URLSearchParams(window.location.search).get("section") || "dashboard"
  loadSectionContent(section)
})

// =============================================
// FUNCIONES DE MODO OSCURO
// =============================================

function toggleDarkMode(event) {
  if (event) {
    event.stopPropagation()
    event.preventDefault()
  }

  const html = document.documentElement
  const isDark = html.classList.toggle("dark")
  localStorage.setItem("darkMode", isDark)
  updateDarkModeButton()
}

function updateDarkModeButton() {
  const isDark = document.documentElement.classList.contains("dark")
  const buttonText = document.getElementById("dark-mode-text")
  const icon = document.querySelector('[onclick="toggleDarkMode()"] i')

  if (buttonText && icon) {
    if (isDark) {
      buttonText.textContent = "Modo Claro"
      icon.classList.replace("fa-moon", "fa-sun")
    } else {
      buttonText.textContent = "Modo Oscuro"
      icon.classList.replace("fa-sun", "fa-moon")
    }
  }
}
// Asegúrate de que el botón de modo oscuro se actualice al cargar
document.addEventListener("DOMContentLoaded", updateDarkModeButton)

// =============================================
// FUNCIONES DE UTILIDAD
// =============================================

function highlightElement(element) {
  document.querySelectorAll(".highlight-element").forEach((el) => {
    el.classList.remove("bg-emerald-50","dark:bg-emerald-900/20","ring-2","ring-emerald-300","dark:ring-emerald-500","highlight-element",)
  })

  if (element) {
    element.classList.add("bg-emerald-50","dark:bg-emerald-900/20","ring-2","ring-emerald-300","dark:ring-emerald-500","highlight-element",)
    setTimeout(() => {
      element.classList.remove("bg-emerald-50","dark:bg-emerald-900/20","ring-2","ring-emerald-300","dark:ring-emerald-500","highlight-element",)
    }, 5000)
  }
}

// Funciones helper para redirección después de acciones
function redirectWithSuccess(action) {
  const currentSection = new URLSearchParams(window.location.search).get("section") || "dashboard"
  window.location.href = `?section=${currentSection}&action=${action}&status=success`
}

function redirectWithError(action, message) {
  const currentSection = new URLSearchParams(window.location.search).get("section") || "dashboard"
  window.location.href = `?section=${currentSection}&action=${action}&status=error&message=${encodeURIComponent(message)}`
}

// Función para mostrar errores de validación de formulario
function showFormErrors(errors) {
  // Primero limpia notificaciones anteriores
  hideNotification()

  // Si hay múltiples errores, mostrarlos en una lista
  if (errors.length > 1) {
    const errorList = errors.map((e) => `• ${e}`).join("\n")
    showPersistentNotification(
      "Errores en el formulario",
      "Por favor corrige los siguientes problemas:\n" + errorList,
      "error",
      { Entendido: () => {} },
    )
  }
  // Si solo hay un error
  else if (errors.length === 1) {
    showNotification("Error", errors[0], "error", { timeout: 7000 })
  }
}

/**
 * Muestra una notificación persistente que requiere acción del usuario
 * @param {string} title - Título de la notificación
 * @param {string} message - Mensaje a mostrar
 * @param {string} type - Tipo de notificación
 * @param {object} buttons - Botones de acción (texto: función)
 */
function showPersistentNotification(title, message, type, buttons = {}) {
  const notification = document.getElementById("notification")
  if (!notification) return

  // Mostrar notificación base
  showNotification(title, message, type, { timeout: 10000 })

  // Añadir botones de acción
  const buttonsContainer = document.createElement("div")
  buttonsContainer.className = "flex justify-end gap-2 mt-3"
  for (const [text, handler] of Object.entries(buttons)) {
    const button = document.createElement("button")
    button.textContent = text
    button.className = "px-3 py-1 rounded text-sm font-medium "

    // Estilo según el tipo de notificación
    if (type === "error") {
      button.className += "bg-red-100 text-red-800 hover:bg-red-200 dark:bg-red-900/30 dark:text-red-100"
    } else if (type === "warning") {
      button.className += "bg-yellow-100 text-yellow-800 hover:bg-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-100"
    } else {
      button.className +="bg-emerald-100 text-emerald-800 hover:bg-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-100"
    }

    button.onclick = () => {
      handler()
      hideNotification()
    }

    buttonsContainer.appendChild(button)
  }

  // Insertar botones antes del botón de cierre
  const notificationContent = notification.querySelector("div")
  const closeBtn = notificationContent.querySelector("button")
  if (closeBtn) {
    notificationContent.insertBefore(buttonsContainer, closeBtn)
  } else {
    notificationContent.appendChild(buttonsContainer)
  }
}

// =============================================
// FUNCIONES DE MODALES
// =============================================

function abrirModal(tipo) {
  const modal = document.getElementById("modal-" + tipo)
  if (!modal) {
    console.error(`Modal no encontrado: modal-${tipo}`)
    return
  }

  modal.classList.remove("hidden")

  // Limpiar formularios para nuevos registros (sin registrar actividad)
  const idElement = document.getElementById(tipo + "-id")
  if (idElement && !idElement.value) {
    limpiarFormularioModal(tipo)
  }
}

function limpiarFormularioModal(tipo) {
  const limpiezas = {
    proyecto: () => {
      document.getElementById("modal-proyecto-title").textContent = "Añadir Proyecto"
      document.getElementById("proyecto-nombre").value = ""
      document.getElementById("proyecto-url").value = ""
      document.getElementById("proyecto-imagenes").value = ""
      document.getElementById("preview-imagenes-proyecto").innerHTML = ""
      document.getElementById("imagen-eliminada").value = "0"
      document.getElementById("imagenes-upload-proyecto").value = ""
    },
    categoria: () => {
      document.getElementById("modal-categoria-title").textContent = "Añadir Categoría"
      document.getElementById("categoria-nombre").value = ""
      document.getElementById("categoria-proyecto-id").value = ""
      document.getElementById("categoria-imagenes").value = "[]"
      document.getElementById("preview-imagenes-categoria").innerHTML = ""
      document.getElementById("imagenes-eliminadas").value = "[]"
      document.getElementById("imagenes-upload-categoria").value = ""
    },
    propiedad: () => {
      document.getElementById("modal-propiedad-title").textContent = "Añadir Propiedad"
      document.getElementById("propiedad-nombre").value = ""
      document.getElementById("propiedad-ubicacion").value = ""
      document.getElementById("propiedad-precio").value = ""
      document.getElementById("propiedad-tipo_inmueble").value = "casa"
      document.getElementById("propiedad-area_terreno").value = ""
      document.getElementById("propiedad-nivel").value = ""
      document.getElementById("propiedad-imagenes").value = "[]"
      document.getElementById("preview-imagenes-propiedad").innerHTML = ""
      document.getElementById("propiedad-tipo_operacion").value = "Venta"
      document.getElementById("propiedad-ambiente").value = ""
      document.getElementById("propiedad-moneda").value = "PEN"
      document.getElementById("imagenes-eliminadas").value = "[]"
      document.getElementById("imagenes-upload-propiedad").value = ""
    },
    asesor: () => {
      document.getElementById("modal-asesor-title").textContent = "Añadir Asesor"
      document.getElementById("asesor-nombre").value = ""
      document.getElementById("asesor-cargo").value = ""
      document.getElementById("asesor-telefono").value = ""
      document.getElementById("preview-imagenes-asesor").innerHTML = ""
      document.getElementById("imagen-eliminada").value = "0"
      document.getElementById("asesor-imagenes").value = ""
      document.getElementById("imagenes-upload-asesor").value = ""
    },
  }

  if (limpiezas[tipo]) {
    limpiezas[tipo]()
  }
}

function cerrarModal(tipo) {
  const idFields = {
    proyecto: "proyecto-id",
    categoria: "categoria-id",
    propiedad: "propiedad-id",
    asesor: "asesor-id",
  }

  if (idFields[tipo]) {
    document.getElementById(idFields[tipo]).value = ""
  }

  document.getElementById("modal-" + tipo).classList.add("hidden")
}

// =============================================
// FUNCIONES PARA VER REGISTROS
// =============================================

// Funciones de proyectos
function verProyecto(id, nombre, url, imagen) {
  const modal = document.getElementById("modal-ver-proyecto")
  const nombreElement = document.getElementById("ver-proyecto-nombre")
  const urlElement = document.getElementById("ver-proyecto-url")
  const imagenContainer = document.getElementById("ver-proyecto-imagen")

  // Establecer contenido de modal
  nombreElement.textContent = nombre
  urlElement.textContent = url || "Sin URL"

  // Mostrar imagen si existe
  imagenContainer.innerHTML = ""
  if (imagen) {
    const img = document.createElement("img")
    img.src = imagen
    img.className = "w-32 h-32 object-cover rounded-lg"
    img.onerror = function () {
      this.src = "uploads/placeholder.jpg"
      this.onerror = null
    }
    imagenContainer.appendChild(img)
  } else {
    imagenContainer.innerHTML ='<div class="w-32 h-32 bg-gray-200 dark:bg-gray-700 rounded-lg flex items-center justify-center text-gray-400"><i class="fas fa-image text-3xl"></i></div>'
  }

  // Ver modal
  modal.classList.remove("hidden")
  modal.classList.add("flex")

  registrarActividad("Proyecto", "Visualización", { id: id, nombre: nombre })
}

function verCategoria(id, nombre, proyecto, imagenes) {
  const modal = document.getElementById("modal-ver-categoria")
  const nombreElement = document.getElementById("ver-categoria-nombre")
  const proyectoElement = document.getElementById("ver-categoria-proyecto")
  const imagenesContainer = document.getElementById("ver-categoria-imagenes")

  // Establecer contenido de modal
  nombreElement.textContent = nombre
  proyectoElement.textContent = proyecto

  // Limpiar y rellenar imágenes
  imagenesContainer.innerHTML = ""

  try {
    const imagenesArray = typeof imagenes === "string" ? JSON.parse(imagenes) : imagenes

    if (imagenesArray && imagenesArray.length > 0) {
      const imageGrid = document.createElement("div")
      imageGrid.className = "grid grid-cols-2 md:grid-cols-3 gap-4 overflow-x-auto pb-2"

      imagenesArray.forEach((img) => {
        const imgContainer = document.createElement("div")
        imgContainer.className = "relative group"

        const imgElement = document.createElement("img")
        imgElement.src = img.ruta_imagen || img.url || img
        imgElement.alt = "Imagen de categoría"
        imgElement.className = "w-full h-40 object-cover rounded-md border border-gray-200 dark:border-gray-700"
        imgElement.onerror = function () {
          this.src = "uploads/placeholder.jpg"
          this.onerror = null
        }

        imgContainer.appendChild(imgElement)
        imageGrid.appendChild(imgContainer)
      })

      imagenesContainer.appendChild(imageGrid)
    } else {
      const noImages = document.createElement("p")
      noImages.className = "text-gray-500 dark:text-gray-400 text-center py-8"
      noImages.textContent = "No hay imágenes disponibles"
      imagenesContainer.appendChild(noImages)
    }
  } catch (e) {
    console.error("Error parsing images:", e)
    const errorMsg = document.createElement("p")
    errorMsg.className = "text-red-500 dark:text-red-400 text-center py-8"
    errorMsg.textContent = "Error al cargar las imágenes"
    imagenesContainer.appendChild(errorMsg)
  }

  // Ver modal
  modal.classList.remove("hidden")
  modal.classList.add("flex")

  registrarActividad("Categoría", "Visualización", {
    id: id,
    nombre: nombre,
    proyecto: proyecto,
    cantidad_imagenes: imagenes ? (typeof imagenes === "string" ? JSON.parse(imagenes).length : imagenes.length) : 0,
  })
}

// Función para formatear el precio con separadores de miles
function formatPrecio(precio) {
  return Number.parseFloat(precio).toLocaleString("es-PE", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

// Funciones de propiedad
function verPropiedad(id, nombre, tipo, ubicacion, precio, moneda, area, nivel, operacion, ambiente, imagenes) {
  const modal = document.getElementById("modal-ver-propiedad")
  if (!modal) return console.error("Modal 'modal-ver-propiedad' no encontrado")

  // Asignar contenido básico directamente
  const nombreElement = document.getElementById("ver-propiedad-nombre")
  const ubicacionElement = document.getElementById("ver-propiedad-ubicacion")
  const precioElement = document.getElementById("ver-propiedad-precio")
  const areaElement = document.getElementById("ver-propiedad-area")
  const nivelElement = document.getElementById("ver-propiedad-nivel")

  if (nombreElement) nombreElement.textContent = nombre
  if (ubicacionElement) ubicacionElement.textContent = ubicacion
  if (precioElement) precioElement.textContent = `${moneda} ${formatPrecio(precio)}`
  if (areaElement) areaElement.textContent = area ? `${area} m²` : "No especificado"
  if (nivelElement) nivelElement.textContent = nivel ? `${nivel} ${nivel === 1 ? "piso" : "pisos"}` : "No especificado"

  setTipo(tipo)
  setOperacion(operacion)
  mostrarAmbientes(ambiente)
  mostrarImagenes(imagenes)

  // Mostrar modal
  modal.classList.remove("hidden")
  modal.classList.add("flex")

  registrarActividad("Propiedad", "Visualización", {id,nombre,tipo,operacion,precio: `${moneda} ${precio}`,cantidad_imagenes: contarImagenes(imagenes),})
}

// Función auxiliar para establecer el tipo de propiedad
function setTipo(tipo) {
  const tipoElement = document.getElementById("ver-propiedad-tipo")
  if (!tipoElement) return

  tipoElement.textContent = tipo.charAt(0).toUpperCase() + tipo.slice(1)

  // Establecer clase según el tipo
  const tipoClasses = {
    casa: "bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-100",
    departamento: "bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-100",
    terreno: "bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-100",
  }

  // Reset classes
  tipoElement.className = "px-3 py-1.5 rounded-full text-xs font-semibold"

  // Add specific class
  const tipoLower = tipo.toLowerCase()
  if (tipoClasses[tipoLower]) {
    tipoElement.className += " " + tipoClasses[tipoLower]
  } else {
    tipoElement.className += " bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
  }
}

// Función auxiliar para establecer el tipo de operación
function setOperacion(operacion) {
  const operacionElement = document.getElementById("ver-propiedad-operacion")
  if (!operacionElement) return

  operacionElement.textContent = operacion

  // Establecer clase según la operación
  const operacionClasses = {
    Venta: "bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-100",
    Alquiler: "bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-100",
    "Alquiler con opción a compra": "bg-teal-100 text-teal-800 dark:bg-teal-900/50 dark:text-teal-100",
  }

  // Reset classes
  operacionElement.className = "px-3 py-1.5 rounded-full text-xs font-semibold"

  // Add specific class
  if (operacionClasses[operacion]) {
    operacionElement.className += " " + operacionClasses[operacion]
  } else {
    operacionElement.className += " bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300"
  }
}

// Función auxiliar para mostrar los ambientes
function mostrarAmbientes(ambiente) {
  const ambientesContainer = document.getElementById("ver-propiedad-ambientes")
  if (!ambientesContainer) return

  // Cargar la librería de iconos Font Awesome si no está cargada
  if (!document.querySelector('link[href*="font-awesome"]')) {
    const link = document.createElement("link")
    link.rel = "stylesheet"
    link.href = "https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    document.head.appendChild(link)
  }

  // Mapeo de iconos por tipo de ambiente
  const getAmbienteIcono = (nombre) => {
    const amb = nombre.toLowerCase()
    const iconos = {
      baño: { icon: "fa-toilet", color: "text-blue-500" },
      lavabo: { icon: "fa-sink", color: "text-blue-400" },
      cocina: { icon: "fa-kitchen-set", color: "text-yellow-500" },
      comedor: { icon: "fa-utensils", color: "text-yellow-600" },
      dormitorio: { icon: "fa-bed", color: "text-purple-500" },
      habitación: { icon: "fa-bed", color: "text-purple-500" },
      closet: { icon: "fa-wardrobe", color: "text-purple-400" },
      sala: { icon: "fa-couch", color: "text-green-500" },
      living: { icon: "fa-tv", color: "text-green-600" },
      jardín: { icon: "fa-tree", color: "text-emerald-500" },
      terraza: { icon: "fa-umbrella-beach", color: "text-emerald-400" },
      piscina: { icon: "fa-water-ladder", color: "text-cyan-500" },
      garaje: { icon: "fa-car", color: "text-gray-500" },
      cochera: { icon: "fa-warehouse", color: "text-gray-600" },
      lavandería: { icon: "fa-soap", color: "text-indigo-500" },
      gimnasio: { icon: "fa-dumbbell", color: "text-red-500" },
      oficina: { icon: "fa-laptop", color: "text-blue-600" },
      default: { icon: "fa-home", color: "text-gray-400" },
    }

    for (const [key, value] of Object.entries(iconos)) {
      if (amb.includes(key)) return value
    }
    return iconos.default
  }

  ambientesContainer.innerHTML = ""

  try {
    const parsed = typeof ambiente === "string" ? JSON.parse(ambiente) : ambiente

    if (parsed && typeof parsed === "object") {
      Object.entries(parsed).forEach(([piso, ambientes]) => {
        const ambienteElement = document.createElement("div")
        ambienteElement.className =
          "bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 mb-3"

        const pisoElement = document.createElement("div")
        pisoElement.className = "text-sm font-medium text-gray-500 dark:text-gray-400 mb-2 flex items-center"

        // Icono para el piso
        const pisoIcon = document.createElement("i")
        pisoIcon.className = "fas fa-layer-group mr-2 text-amber-500"
        pisoElement.appendChild(pisoIcon)
        pisoElement.appendChild(document.createTextNode(piso))

        const ambientesList = document.createElement("div")
        ambientesList.className = "flex flex-wrap gap-2"

        const ambientesArray = Array.isArray(ambientes) ? ambientes : [ambientes]

        ambientesArray.forEach((amb) => {
          const { icon, color } = getAmbienteIcono(amb)
          const ambienteItem = document.createElement("div")
          ambienteItem.className = "flex items-center bg-white dark:bg-gray-700 px-3 py-1.5 rounded-full text-sm"

          const iconElement = document.createElement("i")
          iconElement.className = `fas ${icon} mr-2 ${color}`

          const textElement = document.createElement("span")
          textElement.className = "text-gray-800 dark:text-gray-200"
          textElement.textContent = amb

          ambienteItem.appendChild(iconElement)
          ambienteItem.appendChild(textElement)
          ambientesList.appendChild(ambienteItem)
        })

        ambienteElement.appendChild(pisoElement)
        ambienteElement.appendChild(ambientesList)
        ambientesContainer.appendChild(ambienteElement)
      })
    } else if (ambiente) {
      const { icon, color } = getAmbienteIcono(ambiente)
      const ambienteElement = document.createElement("div")
      ambienteElement.className =
        "bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 flex items-center"

      const iconElement = document.createElement("i")
      iconElement.className = `fas ${icon} mr-3 text-lg ${color}`

      const textElement = document.createElement("span")
      textElement.className = "text-gray-800 dark:text-gray-200"
      textElement.textContent = ambiente

      ambienteElement.appendChild(iconElement)
      ambienteElement.appendChild(textElement)
      ambientesContainer.appendChild(ambienteElement)
    } else {
      ambientesContainer.innerHTML = `
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700 text-center">
          <i class="fas fa-home text-gray-400 text-xl mb-2"></i>
          <p class="text-gray-500 dark:text-gray-400">No se especificaron ambientes</p>
        </div>
      `
    }
  } catch (e) {
    console.error("Error parsing ambientes:", e)
    ambientesContainer.innerHTML = `
      <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-red-200 dark:border-red-700 text-center">
        <i class="fas fa-exclamation-triangle text-red-400 text-xl mb-2"></i>
        <p class="text-red-500 dark:text-red-400">Error al cargar los ambientes</p>
      </div>
    `
  }
}

// Función para mostrar las imágenes
function mostrarImagenes(imagenes) {
  const imagenesContainer = document.getElementById("ver-propiedad-imagenes")
  if (!imagenesContainer) return

  imagenesContainer.innerHTML = ""

  try {
    const imagenesArray = typeof imagenes === "string" ? JSON.parse(imagenes) : imagenes

    if (imagenesArray && imagenesArray.length > 0) {
      const imageGrid = document.createElement("div")
      imageGrid.className = "grid grid-cols-2 md:grid-cols-3 gap-4 overflow-x-auto pb-2"

      imagenesArray.forEach((img) => {
        const imgContainer = document.createElement("div")
        imgContainer.className = "relative group"

        const imgElement = document.createElement("img")
        imgElement.src = img.ruta_imagen || img.url || img
        imgElement.className = "w-full h-40 object-cover rounded-md border border-gray-200 dark:border-gray-700"
        imgElement.onerror = function () {
          this.src = "uploads/placeholder.jpg"
          this.onerror = null
        }

        imgContainer.appendChild(imgElement)
        imageGrid.appendChild(imgContainer)
      })

      imagenesContainer.appendChild(imageGrid)
    } else {
      imagenesContainer.innerHTML =
        '<p class="text-gray-500 dark:text-gray-400 col-span-4">No hay imágenes disponibles</p>'
    }
  } catch (e) {
    console.error("Error parsing images:", e)
    imagenesContainer.innerHTML =
      '<p class="text-gray-500 dark:text-gray-400 col-span-4">Error al cargar las imágenes</p>'
  }
}

// Función auxiliar para contar imágenes
function contarImagenes(imagenes) {
  try {
    const imagenesArray = typeof imagenes === "string" ? JSON.parse(imagenes) : imagenes
    return imagenesArray ? imagenesArray.length : 0
  } catch (e) {
    return 0
  }
}

// Funciones de asesor
function verAsesor(id, nombre, cargo, telefono, imagen = "") {
  const modal = document.getElementById("modal-ver-asesor")
  const nombreElement = document.getElementById("ver-asesor-nombre")
  const cargoElement = document.getElementById("ver-asesor-cargo")
  const telefonoElement = document.getElementById("ver-asesor-telefono")
  const imagenElement = document.getElementById("ver-asesor-imagenes")

  // Establecer contenido de modal
  nombreElement.textContent = nombre
  cargoElement.textContent = cargo
  telefonoElement.textContent = telefono

  // Mostrar imagen si existe
  if (imagen) {
    imagenElement.innerHTML = `
      <img src="${imagen}" alt="Imagen de asesor" 
           class="w-24 h-24 rounded-full object-cover border-2 border-emerald-500"
           onerror="this.src='uploads/placeholder.jpg'; this.onerror=null;">
    `
  } else {
    imagenElement.innerHTML = `
      <div class="w-24 h-24 rounded-full bg-emerald-100 dark:bg-emerald-900 flex items-center justify-center text-emerald-600 dark:text-emerald-300">
        <i class="fas fa-user-tie text-4xl"></i>
      </div>
    `
  }

  // Ver modal
  modal.classList.remove("hidden")
  modal.classList.add("flex")

  registrarActividad("Asesor", "Visualización", {
    id: id,
    nombre: nombre,
    cargo: cargo,
  })
}

// Ver cliente
function verCliente(id, nombre, apellido, dni, telefono, correo, tipoConsulta, mensaje) {
  const modal = document.getElementById("modal-ver-cliente")
  const nombreCompletoElement = document.getElementById("ver-cliente-nombre-completo")
  const dniElement = document.getElementById("ver-cliente-dni")
  const telefonoElement = document.getElementById("ver-cliente-telefono")
  const correoElement = document.getElementById("ver-cliente-correo")
  const tipoConsultaElement = document.getElementById("ver-cliente-tipo-consulta")
  const mensajeElement = document.getElementById("ver-cliente-mensaje")

  // Establecer contenido de modal
  nombreCompletoElement.textContent = `${nombre} ${apellido}`
  dniElement.textContent = dni
  telefonoElement.textContent = telefono
  correoElement.textContent = correo
  tipoConsultaElement.textContent = tipoConsulta || "No especificado"
  mensajeElement.textContent = mensaje || "Sin mensaje"

  // Ver modal
  modal.classList.remove("hidden")
  modal.classList.add("flex")

  registrarActividad("Cliente", "Visualización", {
    id: id,
    nombre: `${nombre} ${apellido}`,
    dni: dni,
    tipoConsulta: tipoConsulta,
  })
}

// =============================================
// FUNCIONES DE EDICIÓN
// =============================================

function editarProyecto(id, nombre, url, imagen) {
  document.getElementById("modal-proyecto-title").textContent = id ? "Editar Proyecto" : "Añadir Proyecto"
  document.getElementById("proyecto-id").value = id
  document.getElementById("proyecto-nombre").value = nombre
  document.getElementById("proyecto-url").value = url || ""

  const preview = document.getElementById("preview-imagenes-proyecto")
  preview.innerHTML = ""

  if (imagen) {
    const container = document.createElement("div")
    container.className = "relative group"

    const imgElement = document.createElement("img")
    imgElement.src = imagen
    imgElement.className = "w-24 h-24 object-cover rounded-full border-2 border-emerald-500"
    imgElement.onerror = function () {
      this.src = "uploads/placeholder.jpg"
      this.onerror = null
    }

    container.appendChild(imgElement)
    preview.appendChild(container)

    document.getElementById("proyecto-imagenes").value = imagen
    document.getElementById("imagen-eliminada").value = "0"
  }

  abrirModal("proyecto")
}

function editarCategoria(id, nombre, proyecto_id, imagenes) {
  document.getElementById("modal-categoria-title").textContent = "Editar Categoría"
  document.getElementById("categoria-id").value = id
  document.getElementById("categoria-nombre").value = nombre
  document.getElementById("categoria-proyecto-id").value = proyecto_id
  document.getElementById("imagenes-eliminadas").value = "[]"

  // Procesar imágenes
  let imagenesArray = []
  try {
    imagenesArray = typeof imagenes === "string" ? JSON.parse(imagenes) : imagenes || []
  } catch (e) {
    console.error("Error parsing images:", e)
    imagenesArray = []
  }

  // Vista previa de imagenes
  const preview = document.getElementById("preview-imagenes-categoria")
  preview.innerHTML = ""

  if (Array.isArray(imagenesArray)) {
    imagenesArray.forEach((img, index) => {
      if (!img) return

      const container = document.createElement("div")
      container.className = "relative group"
      const imgElement = document.createElement("img")
      imgElement.src = img.ruta_imagen || img.url || img
      imgElement.className = "w-24 h-24 object-cover rounded border border-gray-200 dark:border-gray-700"
      imgElement.onerror = function () {
        this.src = "uploads/placeholder.jpg"
        this.onerror = null
      }

      const deleteBtn = document.createElement("button")
      deleteBtn.innerHTML = '<i class="fas fa-times"></i>'
      deleteBtn.className =
        "absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity"
      deleteBtn.onclick = (e) => {
        e.preventDefault()
        e.stopPropagation()

        // Efectos visuales de eliminación
        container.style.opacity = "0.5"
        container.style.border = "2px solid red"

        // Agregar indicador visual de eliminación
        const indicator = document.createElement("div")
        indicator.className = "absolute inset-0 bg-red-500 bg-opacity-50 flex items-center justify-center rounded"
        indicator.innerHTML = '<span class="text-white font-bold text-xs">ELIMINAR</span>'
        container.appendChild(indicator)

        // Si la imagen ya existe en la base de datos (tiene ID)
        if (img.id) {
          const imagenesEliminadas = JSON.parse(document.getElementById("imagenes-eliminadas").value)
          imagenesEliminadas.push(img.id)
          document.getElementById("imagenes-eliminadas").value = JSON.stringify(imagenesEliminadas)
        }

        // Eliminar visualmente después de un breve delay
        setTimeout(() => {
          container.remove()
        }, 500)
      }

      container.appendChild(imgElement)
      container.appendChild(deleteBtn)
      preview.appendChild(container)
    })
  }

  // Configurar dropzone
  abrirModal("categoria")
}

function editarPropiedad(id,nombre,ubicacion,precio,tipo_inmueble,area_terreno,nivel,imagenes,tipo_operacion,ambiente,moneda,) {
  // Configuración básica del formulario
  document.getElementById("modal-propiedad-title").textContent = "Editar Propiedad"
  document.getElementById("propiedad-id").value = id
  document.getElementById("propiedad-nombre").value = nombre
  document.getElementById("propiedad-ubicacion").value = ubicacion
  document.getElementById("propiedad-precio").value = precio
  document.getElementById("propiedad-tipo_inmueble").value = tipo_inmueble
  document.getElementById("propiedad-area_terreno").value = area_terreno
  document.getElementById("propiedad-nivel").value = nivel !== "null" ? nivel : ""
  document.getElementById("propiedad-tipo_operacion").value = tipo_operacion
  document.getElementById("propiedad-moneda").value = moneda

  // Procesar ambiente
  let ambienteTexto = ""
  try {
    const parsed = typeof ambiente === "string" ? JSON.parse(ambiente) : ambiente
    if (parsed && typeof parsed === "object") {
      ambienteTexto = Object.entries(parsed)
        .map(([piso, ambientes]) => `${piso}: ${Array.isArray(ambientes) ? ambientes.join(", ") : ambientes}`)
        .join("; ")
    } else {
      ambienteTexto = ambiente
    }
  } catch (e) {
    ambienteTexto = ambiente
  }
  document.getElementById("propiedad-ambiente").value = ambienteTexto

  // Limpiar el contenedor de imágenes eliminadas
  const imagenesEliminadasContainer = document.getElementById("imagenes-eliminadas-container")
  if (imagenesEliminadasContainer) {
    imagenesEliminadasContainer.innerHTML = ""
  }

  // Procesar imágenes
  let imagenesArray = []
  try {
    imagenesArray = typeof imagenes === "string" ? JSON.parse(imagenes) : imagenes || []
  } catch (e) {
    console.error("Error parsing images:", e)
    imagenesArray = []
  }

  // Mostrar vista previa de imágenes
  const preview = document.getElementById("preview-imagenes-propiedad")
  preview.innerHTML = ""

  if (Array.isArray(imagenesArray)) {
    imagenesArray.forEach((img) => {
      if (!img) return

      const container = document.createElement("div")
      container.className = "relative group"
      container.setAttribute("data-image-id", img.id)

      const imgElement = document.createElement("img")
      imgElement.src = img.ruta_imagen || img.url || img
      imgElement.className = "w-24 h-24 object-cover rounded border border-gray-200 dark:border-gray-700"
      imgElement.onerror = function () {
        this.src = "uploads/placeholder.jpg"
        this.onerror = null
      }

      const deleteBtn = document.createElement("button")
      deleteBtn.innerHTML = '<i class="fas fa-times"></i>'
      deleteBtn.className ="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity"
      deleteBtn.onclick = (e) => {
        e.preventDefault()
        e.stopPropagation()

        // Verificar que la imagen tenga ID válido
        if (img.id && !isNaN(Number.parseInt(img.id))) {
          try {
            const imageId = Number.parseInt(img.id)

            // Crear un campo hidden individual para cada imagen a eliminar
            const hiddenField = document.createElement("input")
            hiddenField.type = "hidden"
            hiddenField.name = "imagen_eliminar[]"
            hiddenField.value = imageId
            if (imagenesEliminadasContainer) {
              imagenesEliminadasContainer.appendChild(hiddenField)
            }

            // Mostrar confirmación visual
            container.style.opacity = "0.5"
            container.style.border = "2px solid red"

            // Agregar indicador visual
            const indicator = document.createElement("div")
            indicator.className = "absolute inset-0 bg-red-500 bg-opacity-50 flex items-center justify-center rounded"
            indicator.innerHTML = '<span class="text-white font-bold text-xs">ELIMINAR</span>'
            container.appendChild(indicator)
          } catch (error) {
            console.error("Error al procesar imagen para eliminar:", error)
          }
        } else {
          console.warn("Imagen sin ID válido:", img)
        }

        // Eliminar visualmente después de un breve delay
        setTimeout(() => {
          container.remove()
        }, 500)
      }

      container.appendChild(imgElement)
      container.appendChild(deleteBtn)
      preview.appendChild(container)
    })
  }

  // Abrir el modal
  abrirModal("propiedad")
}

function editarAsesor(id, nombre, cargo, telefono, imagen = "") {
  // Configurar campos básicos
  document.getElementById("modal-asesor-title").textContent = id ? "Editar Asesor" : "Añadir Asesor"
  document.getElementById("asesor-id").value = id
  document.getElementById("asesor-nombre").value = nombre
  document.getElementById("asesor-cargo").value = cargo
  document.getElementById("asesor-telefono").value = telefono

  // Configurar imagen
  const preview = document.getElementById("preview-imagenes-asesor")
  preview.innerHTML = ""
  const fileInput = document.getElementById("imagenes-upload-asesor")
  fileInput.value = ""

  // Mostrar imagen existente si hay
  if (imagen) {
    const container = document.createElement("div")
    container.className = "relative group"

    const imgElement = document.createElement("img")
    imgElement.src = imagen
    imgElement.className = "w-24 h-24 object-cover rounded-full border-2 border-emerald-500"
    imgElement.onerror = function () {
      this.src = "uploads/placeholder.jpg"
      this.onerror = null
    }

    container.appendChild(imgElement)
    preview.appendChild(container)

    document.getElementById("asesor-imagenes").value = imagen
    document.getElementById("imagen-eliminada").value = "0"
  }

  // Inicializar dropzone solo si no está ya inicializado
  const dropzone = document.getElementById("dropzone-asesor")
  if (dropzone && dropzone.dataset.initialized !== "true") {
    initDropzone("dropzone-asesor", "imagenes-upload-asesor", "preview-imagenes-asesor", "asesor-imagenes")
  }

  abrirModal("asesor")
}
// =============================================
// FUNCIONES DE ELIMINACIÓN
// =============================================

function borrarProyecto(id, nombre) {
  showPersistentNotification(
    "Confirmar eliminación",
    `¿Estás seguro de que deseas borrar el proyecto "${nombre}"? Esta acción no se puede deshacer.`,
    "warning",
    {
      Eliminar: () => {
        registrarActividad(
          "Proyecto",
          "Eliminación",
          {
            ID: id,
            Nombre: nombre,
            Timestamp: new Date().toLocaleString(),
          },
          id,
          "proyectos",
        )

        const form = document.createElement("form")
        form.method = "POST"
        form.action = ""
        form.addEventListener("submit", () => {
          redirectWithSuccess("delete")
        })

        const inputAction = document.createElement("input")
        inputAction.type = "hidden"
        inputAction.name = "action"
        inputAction.value = "borrar_proyecto"

        const inputId = document.createElement("input")
        inputId.type = "hidden"
        inputId.name = "id"
        inputId.value = id

        form.appendChild(inputAction)
        form.appendChild(inputId)
        document.body.appendChild(form)
        form.submit()
      },
      Cancelar: () => {
        showNotification("Acción cancelada", "El proyecto no fue eliminado", "info", { timeout: 1000 })
      },
    },
  )
}

function borrarCategoria(id, nombre) {
  showPersistentNotification(
    "Confirmar eliminación",
    `¿Estás seguro de que deseas borrar la categoría "${nombre}"? Todas sus imágenes también serán eliminadas.`,
    "warning",
    {
      Eliminar: () => {
        registrarActividad(
          "Categoría",
          "Eliminación",
          {
            ID: id,
            Nombre: nombre,
            Timestamp: new Date().toLocaleString(),
          },
          id,
          "categorias",
        )

        const form = document.createElement("form")
        form.method = "POST"
        form.action = ""
        form.addEventListener("submit", () => {
          redirectWithSuccess("delete")
        })

        const inputAction = document.createElement("input")
        inputAction.type = "hidden"
        inputAction.name = "action"
        inputAction.value = "borrar_categoria"

        const inputId = document.createElement("input")
        inputId.type = "hidden"
        inputId.name = "id"
        inputId.value = id

        form.appendChild(inputAction)
        form.appendChild(inputId)
        document.body.appendChild(form)
        form.submit()
      },
      Cancelar: () => {
        showNotification("Acción cancelada", "La categoría no fue eliminada", "info", { timeout: 1000 })
      },
    },
  )
}

function borrarPropiedad(id, nombre) {
  showPersistentNotification(
    "Confirmar eliminación",
    `¿Estás seguro de que deseas borrar la propiedad "${nombre}"?`,
    "warning",
    {
      Eliminar: () => {
        registrarActividad(
          "Propiedad",
          "Eliminación",
          {
            ID: id,
            Nombre: nombre,
            Timestamp: new Date().toLocaleString(),
          },
          id,
          "propiedades",
        )

        const form = document.createElement("form")
        form.method = "POST"
        form.action = ""
        form.addEventListener("submit", () => {
          redirectWithSuccess("delete")
        })

        const inputAction = document.createElement("input")
        inputAction.type = "hidden"
        inputAction.name = "action"
        inputAction.value = "borrar_propiedad"

        const inputId = document.createElement("input")
        inputId.type = "hidden"
        inputId.name = "id"
        inputId.value = id

        form.appendChild(inputAction)
        form.appendChild(inputId)
        document.body.appendChild(form)
        form.submit()
      },
      Cancelar: () => {
        showNotification("Acción cancelada", "La propiedad no fue eliminada", "info", { timeout: 1000 })
      },
    },
  )
}

function borrarAsesor(id, nombre) {
  showPersistentNotification(
    "Confirmar eliminación",
    `¿Estás seguro de que deseas borrar al asesor "${nombre}"?`,
    "warning",
    {
      Eliminar: () => {
        registrarActividad(
          "Asesor",
          "Eliminación",
          {
            ID: id,
            Nombre: nombre,
            Timestamp: new Date().toLocaleString(),
          },
          id,
          "asesores",
        )

        const form = document.createElement("form")
        form.method = "POST"
        form.action = ""
        form.addEventListener("submit", () => {
          redirectWithSuccess("delete")
        })

        const inputAction = document.createElement("input")
        inputAction.type = "hidden"
        inputAction.name = "action"
        inputAction.value = "borrar_asesor"

        const inputId = document.createElement("input")
        inputId.type = "hidden"
        inputId.name = "id"
        inputId.value = id

        form.appendChild(inputAction)
        form.appendChild(inputId)
        document.body.appendChild(form)
        form.submit()
      },
      Cancelar: () => {
        showNotification("Acción cancelada", "El asesor no fue eliminado", "info", { timeout: 1000 })
      },
    },
  )
}

function borrarCliente(id, nombre) {
  showPersistentNotification(
    "Confirmar eliminación",
    `¿Estás seguro de que deseas borrar al cliente "${nombre}"?`,
    "warning",
    {
      Eliminar: () => {
        registrarActividad(
          "Cliente",
          "Eliminación",
          {
            ID: id,
            Nombre: nombre,
            Timestamp: new Date().toLocaleString(),
          },
          id,
          "clientes",
        )

        const form = document.createElement("form")
        form.method = "POST"
        form.action = ""
        form.addEventListener("submit", () => {
          redirectWithSuccess("delete")
        })

        const inputAction = document.createElement("input")
        inputAction.type = "hidden"
        inputAction.name = "action"
        inputAction.value = "borrar_cliente"

        const inputId = document.createElement("input")
        inputId.type = "hidden"
        inputId.name = "id"
        inputId.value = id

        form.appendChild(inputAction)
        form.appendChild(inputId)
        document.body.appendChild(form)
        form.submit()
      },
      Cancelar: () => {
        showNotification("Acción cancelada", "El cliente no fue eliminado", "info", { timeout: 1000 })
      },
    },
  )
}

// =============================================
// SISTEMA DE ACTIVIDADES
// =============================================

// Función para navegar desde el historial de actividades
function navegarActividad(seccion, elementoId) {
  cerrarModal("actividad")

  // Mapeo completo y definitivo de nombres de sección
  const seccionesMap = {
    // Singular a plural
    categoria: "categorias",
    propiedad: "propiedades",
    asesor: "asesores",
    proyecto: "proyectos",
    cliente: "clientes",
    // También manejar casos donde ya viene en plural
    categorias: "categorias",
    propiedades: "propiedades",
    asesores: "asesores",
    proyectos: "proyectos",
    clientes: "clientes",
    // Manejar casos con errores de pluralización
    categorías: "categorias",
    propiedads: "propiedades",
    asesors: "asesores",
  }

  // Normalizar el nombre de la sección
  const seccionNormalizada = seccion.toLowerCase().trim()
  const seccionCorrecta = seccionesMap[seccionNormalizada] || seccionNormalizada

  // Navegar a la sección correcta
  navigateTo(seccionCorrecta)

  // Resaltar el elemento después de cargar la página
  setTimeout(() => {
    const row = document.querySelector(`#${seccionCorrecta}-container [data-id="${elementoId}"]`)
    if (row) {
      row.scrollIntoView({
        behavior: "smooth",
        block: "center",
      })
      highlightElement(row)
    } else {
      console.warn(`No se encontró elemento con ID ${elementoId} en sección ${seccionCorrecta}`)
    }
  }, 500)
}

// Función helper para normalizar nombres de sección
function normalizarSeccion(seccion) {
  const seccionesMap = {
    categoria: "categorias",
    propiedad: "propiedades",
    asesor: "asesores",
    proyecto: "proyectos",
    cliente: "clientes",
    categorias: "categorias",
    propiedades: "propiedades",
    asesores: "asesores",
    proyectos: "proyectos",
    clientes: "clientes",
  }

  return seccionesMap[seccion.toLowerCase()] || seccion
}

// Función para actualizar los recuentos de filtros
function updateFilterCounts(actividades) {
  const counts = {
    todas: actividades.length,
    navegacion: actividades.filter((a) => a.tipo === "Navegación").length,
    busqueda: actividades.filter((a) => a.tipo === "Búsqueda").length,
    creacion: actividades.filter((a) => a.accion === "Creación").length,
    edicion: actividades.filter((a) => a.accion === "Edición").length,
    eliminacion: actividades.filter((a) => a.accion === "Eliminación").length,
  }

  for (const [filtro, count] of Object.entries(counts)) {
    const element = document.getElementById(`count-${filtro}`)
    if (element) {
      element.textContent = count
    }
  }
}

// Función para resaltar el filtro activo
function highlightActiveFilter(filtro) {
  // Restablecer todos los botones de filtro
  document.querySelectorAll("#modal-actividad button").forEach((btn) => {
    btn.classList.remove("bg-emerald-100", "dark:bg-emerald-900/30", "text-emerald-800", "dark:text-emerald-200")
    btn.classList.add("hover:bg-gray-100", "dark:hover:bg-gray-700", "text-gray-700", "dark:text-gray-300")
    const countSpan = btn.querySelector("span:last-child")
    if (countSpan) {
      countSpan.classList.remove("bg-emerald-600", "text-white")
      countSpan.classList.add("bg-gray-200", "dark:bg-gray-700", "text-gray-800", "dark:text-gray-300")
    }
  })

  // Resaltar el filtro activo
  const activeBtn = document.querySelector(`#modal-actividad button[onclick="filtrarActividades('${filtro}')"]`)
  if (activeBtn) {
    activeBtn.classList.add("bg-emerald-100", "dark:bg-emerald-900/30", "text-emerald-800", "dark:text-emerald-200")
    activeBtn.classList.remove("hover:bg-gray-100", "dark:hover:bg-gray-700", "text-gray-700", "dark:text-gray-300")
    const countSpan = activeBtn.querySelector("span:last-child")
    if (countSpan) {
      countSpan.classList.add("bg-emerald-600", "text-white")
      countSpan.classList.remove("bg-gray-200", "dark:bg-gray-700", "text-gray-800", "dark:text-gray-300")
    }
  }

  // Actualizar la selección móvil si existe
  const mobileSelect = document.getElementById("filtro-movil")
  if (mobileSelect) {
    mobileSelect.value = filtro
  }
}

// Función para filtrar actividades
function filtrarActividades(filtro, terminoBusqueda = "") {
  if (!terminoBusqueda && document.getElementById("actividad-search")) {
    terminoBusqueda = document.getElementById("actividad-search").value
  }
  mostrarActividad(filtro, terminoBusqueda)
}

// Función para mostrar el modal de actividad
function mostrarActividad(filtro = "todas", terminoBusqueda = "") {
  try {
    let actividades = []
    try {
      const actividadesStr = localStorage.getItem("actividades")
      actividades = actividadesStr ? JSON.parse(actividadesStr) : []
      if (!Array.isArray(actividades)) {
        actividades = []
      }
    } catch (e) {
      console.error("Error al parsear actividades:", e)
      actividades = []
    }

    const actividadList = document.getElementById("actividad-list")
    const actividadCount = document.getElementById("actividad-count")

    if (!actividadList || !actividadCount) {
      console.error("Elementos del DOM para actividades no encontrados")
      return
    }

    // Mapeo de nombres de filtros
    const nombresFiltros = {
      todas: "Completo",
      navegacion: "Navegación",
      busqueda: "Búsqueda",
      creacion: "Creación",
      edicion: "Edición",
      eliminacion: "Eliminación",
    }

    // Filtrar actividades
    let actividadesFiltradas = actividades

    // Aplicar filtro por tipo
    if (filtro !== "todas") {
      actividadesFiltradas = actividades.filter((act) => {
        if (filtro === "navegacion") return act.tipo === "Navegación"
        if (filtro === "busqueda") return act.tipo === "Búsqueda"
        if (filtro === "creacion") return act.accion === "Creación"
        if (filtro === "edicion") return act.accion === "Edición"
        if (filtro === "eliminacion") return act.accion === "Eliminación"
        return true
      })
    }

    // Aplicar búsqueda si hay un término
    if (terminoBusqueda.trim() !== "") {
      const term = terminoBusqueda.toLowerCase()
      actividadesFiltradas = actividadesFiltradas.filter((act) => {
        return JSON.stringify(act).toLowerCase().includes(term)
      })
    }

    // Actualizar contadores
    actividadCount.textContent = actividadesFiltradas.length
    updateFilterCounts(actividades)

    // Generar HTML agrupado por fecha
    let html = `
      <div class="mb-4 flex gap-3">
        <button onclick="exportarActividadesFiltradas('${filtro}')" 
                class="flex-none flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg whitespace-nowrap">
          <i class="fas fa-file-excel"></i>
          Exportar ${nombresFiltros[filtro]}
        </button>

        <button onclick="limpiarActividad()" 
                class="flex-none flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg whitespace-nowrap">
          <i class="fas fa-trash-alt"></i>
          Limpiar Historial
        </button>
      </div>
      <div class="border-b border-gray-200 dark:border-gray-700 mb-4"></div>
    `

    if (actividadesFiltradas.length === 0) {
      html += `
        <div class="text-center py-8">
          <i class="fas fa-clipboard-list text-4xl text-gray-300 dark:text-gray-600 mb-2"></i>
          <p class="text-gray-500 dark:text-gray-400">No hay actividades que coincidan con los filtros</p>
        </div>
      `
    } else {
      // Actividades grupales por fecha
      const actividadesPorFecha = {}
      actividadesFiltradas.forEach((actividad) => {
        const fecha = new Date(actividad.fecha)
        const fechaKey = fecha.toLocaleDateString("es-ES", {
          year: "numeric",
          month: "long",
          day: "numeric",
        })
        if (!actividadesPorFecha[fechaKey]) {
          actividadesPorFecha[fechaKey] = []
        }
        actividadesPorFecha[fechaKey].push(actividad)
      })

      // Generar HTML para cada grupo de fechas
      for (const [fecha, actividadesDelDia] of Object.entries(actividadesPorFecha)) {
        html += `<div class="mb-6">
                  <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 mb-3">${fecha}</h3>
                  <div class="space-y-3">`

        actividadesDelDia.forEach((actividad) => {
          const fechaHora = new Date(actividad.fecha)
          const hora = fechaHora.toLocaleTimeString("es-ES", {
            hour: "2-digit",
            minute: "2-digit",
          })

          // Determinar el icono y el color según el tipo de actividad
          let icono, colorBorde, textoAccion
          switch (actividad.accion) {
            case "Creación":
              icono = "fa-plus-circle"
              colorBorde = "border-l-green-500"
              textoAccion = "creó"
              break
            case "Edición":
            case "Edición":
              icono = "fa-edit"
              colorBorde = "border-l-yellow-500"
              textoAccion = "editó"
              break
            case "Eliminación":
              icono = "fa-trash-alt"
              colorBorde = "border-l-red-500"
              textoAccion = "eliminó"
              break
            case "Navegación":
            case "Navegación a sección":
              icono = "fa-compass"
              colorBorde = "border-l-blue-500"
              textoAccion = "navegó a"
              break
            case "Búsqueda":
            case "Búsqueda realizada":
              icono = "fa-search"
              colorBorde = "border-l-purple-500"
              textoAccion = "buscó"
              break
            case "Visualización":
              icono = "fa-eye"
              colorBorde = "border-l-indigo-500"
              textoAccion = "visualizó"
              break
            default:
              icono = "fa-circle"
              colorBorde = "border-l-gray-500"
              textoAccion = actividad.accion.toLowerCase()
          }

          // Detalles de la compilación
          let detallesHtml = ""
          if (actividad.detalles && Object.keys(actividad.detalles).length > 0) {
            detallesHtml = '<div class="mt-2 text-sm text-gray-600 dark:text-gray-400 space-y-1">'
            for (const [key, value] of Object.entries(actividad.detalles)) {
              detallesHtml += `<div><span class="font-medium">${key}:</span> ${value}</div>`
            }
            detallesHtml += "</div>"
          }

          // Crear un elemento en el que se pueda hacer clic, si corresponde
          let elementoHtml = ""
          if (
            actividad.esClickeable &&
            actividad.seccion &&
            actividad.accion !== "Eliminación" &&
            actividad.accion !== "Navegación"
          ) {
            elementoHtml = `
            <div class="mt-2">
              <button onclick="navegarActividad('${actividad.seccion}', ${actividad.elementoId})" 
              class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline">
              <i class="fas fa-arrow-right mr-1"></i> 
              Ir a ${actividad.tipo.toLowerCase()}
              </button>
            </div>
            `
          }
          html += `
            <div class="activity-item p-4 bg-white dark:bg-gray-800 rounded-lg shadow-sm border-l-4 ${colorBorde} hover:shadow-md transition-shadow">
              <div class="flex justify-between items-start">
                <div class="flex items-start">
                  <i class="fas ${icono} mt-1 mr-3 text-lg ${colorBorde.replace("border-l-", "text-")}"></i>
                  <div>
                    <div class="text-gray-800 dark:text-gray-200">
                      <span class="font-medium">${actividad.usuario}</span>
                      <span> ${textoAccion} ${actividad.tipo.toLowerCase()}</span>
                    </div>
                    ${detallesHtml}
                    ${elementoHtml}
                  </div>
                </div>
                <div class="text-xs text-gray-400 whitespace-nowrap ml-2">
                  ${hora}
                </div>
              </div>
            </div>
          `
        })
        html += `</div></div>`
      }
    }

    actividadList.innerHTML = html
    abrirModal("actividad")

    // Resaltar el filtro activo
    highlightActiveFilter(filtro)
  } catch (e) {
    console.error("Error crítico en mostrarActividad:", e)
    showNotification("Error", "No se pudo cargar el historial de actividades", "error")
  }
}

// Función para borrar el historial de actividad
function limpiarActividad() {
  showPersistentNotification(
    "Confirmar eliminación",
    "¿Estás seguro de que deseas eliminar todo el historial de actividad? Esta acción no se puede deshacer.",
    "warning",
    {
      "Eliminar todo": () => {
        localStorage.removeItem("actividades")
        mostrarActividad()
        showNotification("Historial limpiado", "Todos los registros de actividad han sido eliminados", "deleted")
      },
      Cancelar: () => {},
    },
  )
}

// Exportar registro de actividades (excel) por filtro
function exportarActividadesFiltradas(filtro) {
  try {
    const actividadesStr = localStorage.getItem("actividades")
    const actividades = actividadesStr ? JSON.parse(actividadesStr) : []

    if (!Array.isArray(actividades)) {
      showNotification("Error", "Datos de actividades no válidos", "error")
      return
    }

    // Aplicar filtros
    let actividadesFiltradas = actividades
    let filtroTexto = "Todos los registros"

    if (filtro !== "todas") {
      actividadesFiltradas = actividades.filter((act) => {
        if (filtro === "navegacion") {
          filtroTexto = "Navegación"
          return act.tipo === "Navegación"
        }
        if (filtro === "busqueda") {
          filtroTexto = "Búsquedas"
          return act.tipo === "Búsqueda"
        }
        if (filtro === "creacion") {
          filtroTexto = "Creaciones"
          return act.accion === "Creación"
        }
        if (filtro === "edicion") {
          filtroTexto = "Ediciones"
          return act.accion === "Edición"
        }
        if (filtro === "eliminacion") {
          filtroTexto = "Eliminaciones"
          return act.accion === "Eliminación"
        }
        return true
      })
    }

    if (actividadesFiltradas.length === 0) {
      showNotification("Advertencia", "No hay actividades con los filtros seleccionados", "warning")
      return
    }

    // Preparar datos para exportar
    const actividadesParaExportar = actividadesFiltradas.map((act) => {
      return {
        ...act,
        detalles: act.detalles && typeof act.detalles === "object" ? JSON.stringify(act.detalles) : act.detalles,
      }
    })

    // Crear formulario temporal
    const form = document.createElement("form")
    form.method = "POST"
    form.action = "exportar_actividades.php"

    // Campos ocultos
    const inputActividades = document.createElement("input")
    inputActividades.type = "hidden"
    inputActividades.name = "actividades"
    inputActividades.value = JSON.stringify(actividadesParaExportar)

    const fecha = new Date().toISOString().slice(0, 10)
    const inputFilename = document.createElement("input")
    inputFilename.type = "hidden"
    inputFilename.name = "filename"
    inputFilename.value = `Reporte_Actividades_${filtroTexto}_${fecha}.xlsx`

    form.appendChild(inputActividades)
    form.appendChild(inputFilename)
    document.body.appendChild(form)
    form.submit()

    // Registrar actividad
    registrarActividad("Reporte", "Exportación de historial", {
      Formato: "Excel",
      Cantidad: actividadesFiltradas.length,
      Filtros: filtroTexto,
    })
  } catch (error) {
    console.error("Error al exportar actividades:", error)
    showNotification("Error", "No se pudo generar el reporte", "error")
  }
}

// =============================================
// INICIALIZACIÓN DE COMPONENTES
// =============================================

function initializeDropzones() {
  setTimeout(() => {
    initDropzone("dropzone-proyecto", "imagenes-upload-proyecto", "preview-imagenes-proyecto", "proyecto-imagenes")
    initDropzone("dropzone-categoria", "imagenes-upload-categoria", "preview-imagenes-categoria", "categoria-imagenes")
    initDropzone("dropzone-propiedad", "imagenes-upload-propiedad", "preview-imagenes-propiedad", "propiedad-imagenes")
    initDropzone("dropzone-asesor", "imagenes-upload-asesor", "preview-imagenes-asesor", "asesor-imagenes")
  }, 100)
}

function setupAllTables() {
  const tables = [
    { table: "tabla-proyectos", search: "table-search-proyectos", pagination: "pagination-proyectos" },
    { table: "tabla-categorias", search: "table-search-categorias", pagination: "pagination-categorias" },
    { table: "tabla-propiedades", search: "table-search-propiedades", pagination: "pagination-propiedades" },
    { table: "tabla-asesores", search: "table-search-asesores", pagination: "pagination-asesores" },
    { table: "tabla-clientes", search: "table-search-clientes", pagination: "pagination-clientes" },
  ]

  tables.forEach((config) => {
    setupTable(config.table, config.search, config.pagination)
  })
}

// =============================================
// FUNCIONES DE DROPZONE
// =============================================
function initDropzone(dropzoneId, inputId, previewId) {
  const dropzone = document.getElementById(dropzoneId)
  const fileInput = document.getElementById(inputId)
  const preview = document.getElementById(previewId)

  // Si ya está inicializado, no hagas nada
  if (dropzone._initialized) return;
  dropzone._initialized = true;

  // Array para mantener las imágenes seleccionadas
  let selectedImages = []

  dropzone.addEventListener("click", () => {
    fileInput.value = "" // Resetear el input para permitir seleccionar la misma imagen otra vez
    fileInput.click()
  })

  fileInput.addEventListener("change", handleFileSelect)

  function handleFileSelect(e) {
    const files = e.target.files
    if (!files || files.length === 0) return

    // Para el dropzone de asesor (imagen única)
    if (dropzoneId === "dropzone-asesor") {
      preview.innerHTML = ""
      const file = files[0]

      if (!file.type.match("image.*")) {
        notificationSystem.show("Error", "Por favor, sube un archivo de imagen válido", "error")
        return
      }

      if (file.size > 5 * 1024 * 1024) {
        notificationSystem.show("Error", "La imagen es demasiado grande (máximo 5MB)", "error")
        return
      }

      selectedImages = [file] // Solo mantener la última imagen para asesor

      const reader = new FileReader()
      reader.onload = (e) => {
        preview.innerHTML = createImagePreview(e.target.result, true)
      }
      reader.readAsDataURL(file)
    } else {
      // Para propiedades (múltiples imágenes)
      Array.from(files).forEach((file) => {
        if (!file.type.match("image.*")) return

        // Verificar si la imagen ya fue seleccionada
        const isDuplicate = selectedImages.some((img) => img.name === file.name && img.size === file.size)

        if (!isDuplicate) {
          selectedImages.push(file)
        }
      })

      // Mostrar vista previa de todas las imágenes
      renderPreview()
    }
  }

  function renderPreview() {
    preview.innerHTML = ""

    selectedImages.forEach((file, index) => {
      const reader = new FileReader()
      reader.onload = (e) => {
        const container = document.createElement("div")
        container.className = "relative group"
        container.dataset.index = index

        const imgElement = document.createElement("img")
        imgElement.src = e.target.result
        imgElement.className = "w-24 h-24 object-cover rounded border border-gray-200 dark:border-gray-700"

        const deleteBtn = document.createElement("button")
        deleteBtn.innerHTML = '<i class="fas fa-times"></i>'
        deleteBtn.className =
          "absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity"
        deleteBtn.onclick = (e) => {
          e.preventDefault()
          e.stopPropagation()
          const indexToRemove = Number.parseInt(container.dataset.index)
          selectedImages.splice(indexToRemove, 1)
          renderPreview()
        }

        container.appendChild(imgElement)
        container.appendChild(deleteBtn)
        preview.appendChild(container)
      }
      reader.readAsDataURL(file)
    })

    // Actualizar el input file antes de enviar el formulario
    updateFileInput()
  }

  function updateFileInput() {
    // Crear un nuevo DataTransfer para los archivos seleccionados
    const dataTransfer = new DataTransfer()
    selectedImages.forEach((file) => dataTransfer.items.add(file))
    fileInput.files = dataTransfer.files
  }

  // Asegurarse de actualizar el input file antes de enviar el formulario
  const form = fileInput.closest("form")
  if (form) {
    form.addEventListener("submit", () => {
      updateFileInput()
    })
  }
  // Funciones de drag and drop (opcional)
  ;["dragenter", "dragover", "dragleave", "drop"].forEach((eventName) => {
    dropzone.addEventListener(eventName, preventDefaults, false)
  })

  function preventDefaults(e) {
    e.preventDefault()
    e.stopPropagation()
  }
  ;["dragenter", "dragover"].forEach((eventName) => {
    dropzone.addEventListener(eventName, highlight, false)
  })
  ;["dragleave", "drop"].forEach((eventName) => {
    dropzone.addEventListener(eventName, unhighlight, false)
  })

  function highlight() {
    dropzone.classList.add("border-emerald-500", "bg-emerald-50", "dark:bg-emerald-900/20")
  }

  function unhighlight() {
    dropzone.classList.remove("border-emerald-500", "bg-emerald-50", "dark:bg-emerald-900/20")
  }

  dropzone.addEventListener("drop", (e) => {
    const dt = e.dataTransfer
    const files = dt.files
    handleFileSelect({ target: { files } })
  })
}

// Función auxiliar para crear vista previa de imagen
function createImagePreview(src, isRound = false) {
  return `
    <div class="relative group">
      <img src="${src}" class="w-24 h-24 object-cover rounded${isRound ? "-full border-2 border-emerald-500" : " border border-gray-200 dark:border-gray-700"}" 
           onerror="this.src='uploads/placeholder.jpg'; this.onerror=null;">
      <button class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity"
              onclick="this.parentElement.remove();">
        <i class="fas fa-times"></i>
      </button>
    </div>
  `
}

// =============================================
// FUNCIONES DE TABLA
// =============================================

function setupTable(tableId, searchId, paginationId) {
  const table = document.getElementById(tableId)
  const searchInput = document.getElementById(searchId)
  const paginationContainer = document.getElementById(paginationId)

  if (!table || !searchInput || !paginationContainer) {
    console.error(`Elementos no encontrados para la tabla ${tableId}`)
    return
  }

  // Añadir estilos de paginación si no existen
  if (!document.getElementById("table-pagination-styles")) {
    const style = document.createElement("style")
    style.id = "table-pagination-styles"
    style.textContent = `
      .pagination-btn {
        padding: 0.5rem 0.75rem;
        border-radius: 0.375rem;
        margin: 0 0.25rem;
        background-color: #f9fafb;
        color: #374151;
        border: 1px solid #e5e7eb;
        transition: all 0.2s;
      }
      .dark .pagination-btn {
        background-color: #1f2937;
        color: #e5e7eb;
        border-color: #374151;
      }
      .pagination-btn:hover:not(:disabled) {
        background-color: #f3f4f6;
        border-color: #d1d5db;
      }
      .dark .pagination-btn:hover:not(:disabled) {
        background-color: #374151;
        border-color: #4b5563;
      }
      .pagination-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
      }
      .pagination-btn.active {
        background-color: #10b981;
        color: white;
        border-color: #059669;
      }
      .dark .pagination-btn.active {
        background-color: #059669;
        border-color: #10b981;
      }
    `
    document.head.appendChild(style)
  }

  const rows = Array.from(table.querySelectorAll("tbody tr"))
  const rowsPerPage = 10
  let currentPage = 1
  let filteredRows = [...rows]

  // Inicializar
  updateTable()

  // Funcionalidad de búsqueda
  searchInput.addEventListener("input", function () {
    const searchTerm = this.value.toLowerCase().trim()

    // Si el término de búsqueda está vacío, mostrar todas las filas
    if (searchTerm === "") {
      filteredRows = [...rows]
    } else {
      // Filtrar filas que contengan el término de búsqueda
      filteredRows = rows.filter((row) => {
        const text = row.textContent.toLowerCase()
        return text.includes(searchTerm)
      })
    }

    currentPage = 1
    updateTable()

    // Registrar actividad de búsqueda si el término tiene al menos 3 caracteres
    if (searchTerm.length >= 3) {
      registrarActividad("Tabla", "Búsqueda", {
        tabla: tableId,
        término: searchTerm,
        resultados: filteredRows.length,
      })
    }
  })

  // Actualizar la tabla
  function updateTable() {
    const startIndex = (currentPage - 1) * rowsPerPage
    const endIndex = startIndex + rowsPerPage
    const paginatedRows = filteredRows.slice(startIndex, endIndex)

    // Ocultar todas las filas
    rows.forEach((row) => row.classList.add("hidden"))

    // Mostrar solo las filas de la página actual
    paginatedRows.forEach((row) => row.classList.remove("hidden"))

    // Actualizar paginación y contadores
    updatePagination()
    updateCounters()
  }

  // Actualizar contadores con mejor formato
  function updateCounters() {
    const showingElement = document.getElementById(`showing-${tableId.split("-")[1]}`)
    const totalElement = document.getElementById(`total-${tableId.split("-")[1]}`)

    if (showingElement && totalElement) {
      if (filteredRows.length > 0) {
        const startIndex = (currentPage - 1) * rowsPerPage
        const endIndex = Math.min(startIndex + rowsPerPage, filteredRows.length)
        showingElement.textContent = `${startIndex + 1}-${endIndex}`
      } else {
        showingElement.textContent = "0"
      }

      totalElement.textContent = filteredRows.length.toString()
    }
  }

  // Actualizar paginación con mejor UX
  function updatePagination() {
    const totalPages = Math.max(1, Math.ceil(filteredRows.length / rowsPerPage))
    paginationContainer.innerHTML = ""

    // Botón anterior
    const prevButton = document.createElement("button")
    prevButton.className = "pagination-btn"
    prevButton.innerHTML = '<i class="fas fa-chevron-left"></i>'
    prevButton.disabled = currentPage === 1
    prevButton.setAttribute("aria-label", "Página anterior")
    prevButton.addEventListener("click", () => {
      if (currentPage > 1) {
        currentPage--
        updateTable()
      }
    })

    // Botón siguiente
    const nextButton = document.createElement("button")
    nextButton.className = "pagination-btn"
    nextButton.innerHTML = '<i class="fas fa-chevron-right"></i>'
    nextButton.disabled = currentPage === totalPages
    nextButton.setAttribute("aria-label", "Página siguiente")
    nextButton.addEventListener("click", () => {
      if (currentPage < totalPages) {
        currentPage++
        updateTable()
      }
    })

    // Botones de página con mejor distribución
    const pageButtons = []
    const maxVisiblePages = 5

    // Calcular rango de páginas a mostrar
    let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2))
    const endPage = Math.min(totalPages, startPage + maxVisiblePages - 1)

    // Ajustar si no hay suficientes páginas al final
    if (endPage - startPage + 1 < maxVisiblePages) {
      startPage = Math.max(1, endPage - maxVisiblePages + 1)
    }

    // Añadir botón de primera página si es necesario
    if (startPage > 1) {
      const firstPageButton = document.createElement("button")
      firstPageButton.className = "pagination-btn"
      firstPageButton.textContent = "1"
      firstPageButton.addEventListener("click", () => {
        currentPage = 1
        updateTable()
      })
      pageButtons.push(firstPageButton)

      // Añadir elipsis si hay un salto
      if (startPage > 2) {
        const ellipsis = document.createElement("span")
        ellipsis.className = "px-2 text-gray-500"
        ellipsis.textContent = "..."
        pageButtons.push(ellipsis)
      }
    }

    // Añadir botones de página numerados
    for (let i = startPage; i <= endPage; i++) {
      const pageButton = document.createElement("button")
      pageButton.className = `pagination-btn ${i === currentPage ? "active" : ""}`
      pageButton.textContent = i.toString()
      pageButton.addEventListener("click", () => {
        currentPage = i
        updateTable()
      })
      pageButtons.push(pageButton)
    }

    // Añadir botón de última página si es necesario
    if (endPage < totalPages) {
      // Añadir elipsis si hay un salto
      if (endPage < totalPages - 1) {
        const ellipsis = document.createElement("span")
        ellipsis.className = "px-2 text-gray-500"
        ellipsis.textContent = "..."
        pageButtons.push(ellipsis)
      }

      const lastPageButton = document.createElement("button")
      lastPageButton.className = "pagination-btn"
      lastPageButton.textContent = totalPages.toString()
      lastPageButton.addEventListener("click", () => {
        currentPage = totalPages
        updateTable()
      })
      pageButtons.push(lastPageButton)
    }

    // Agregar botones al contenedor
    paginationContainer.appendChild(prevButton)
    pageButtons.forEach((button) => paginationContainer.appendChild(button))
    paginationContainer.appendChild(nextButton)
  }
}
// =============================================
// EVENT LISTENERS GLOBALES
// =============================================

// Cerrar modales con Escape
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    const modals = document.querySelectorAll('[id^="modal-"]')
    modals.forEach((modal) => {
      if (!modal.classList.contains("hidden")) {
        const modalId = modal.id.replace("modal-", "")
        cerrarModal(modalId)
      }
    })
  }
})

// Cerrar menús al hacer clic fuera
document.addEventListener("click", (e) => {
  const sidebar = document.getElementById("sidebar")
  const mobileMenu = document.getElementById("mobile-menu")

  if (
    sidebar &&
    !sidebar.contains(e.target) &&
    !e.target.closest("#menu-btn") &&
    !sidebar.classList.contains("-translate-x-full")
  ) {
    closeSidebar()
  }

  if (
    mobileMenu &&
    !mobileMenu.contains(e.target) &&
    !e.target.closest("#menu-btn") &&
    !mobileMenu.classList.contains("hidden")
  ) {
    toggleMobileMenu()
  }
})

// Menú de usuario
document.addEventListener("DOMContentLoaded", () => {
  const userMenuButton = document.getElementById("user-menu-button")
  const userMenu = document.getElementById("user-menu")

  if (userMenuButton && userMenu) {
    userMenuButton.addEventListener("click", (e) => {
      e.stopPropagation()
      userMenu.classList.toggle("hidden")
    })

    // Cerrar el menú al hacer clic fuera de él
    document.addEventListener("click", () => {
      userMenu.classList.add("hidden")
    })

    // Evitar que el menú se cierre al hacer clic dentro de él
    userMenu.addEventListener("click", (e) => {
      e.stopPropagation()
    })
  }
})
// =============================================
// FUNCIÓN DE PRUEBA PARA NOTIFICACIONES
// =============================================
function testNotifications() {
  console.log("🧪 Probando notificaciones...")

  setTimeout(() => notificationSystem.show("Prueba Éxito", "Esta es una notificación de éxito", "success"), 500)
  setTimeout(() => notificationSystem.show("Prueba Error", "Esta es una notificación de error", "error"), 500)
  setTimeout(
    () => notificationSystem.show("Prueba Advertencia", "Esta es una notificación de advertencia", "warning"),
    500,
  )
  setTimeout(() => notificationSystem.show("Prueba Info", "Esta es una notificación informativa", "info"), 500)
}
// Exponer función globalmente para pruebas
window.testNotifications = testNotifications
