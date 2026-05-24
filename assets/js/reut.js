class ComponentLoader {
    static async loadAll() {
        await this.loadComponent("nav", "nav-container")
        await this.loadComponent("custom-modal", "contacto-container")
        await this.loadComponent("footer", "footer-container")
        await this.loadProyectosMenu()
        await this.loadPropiedadesMenu()
        this.setupEventListeners()
        this.setupContactForm()
    }
    static async loadComponent(componentName, containerId) {
        try {
        const response = await fetch(`/TF/reutilizables/${componentName}.html`)
        if (!response.ok) throw new Error("Network response was not ok")
        const html = await response.text()
        document.getElementById(containerId).innerHTML = html
        } catch (error) {
        console.error(`Error loading ${componentName}:`, error)
        }
    }
    static async loadPropiedadesMenu() {
        try {
            const response = await fetch("/TF/api/propiedades/propi-ctrl.php")
            if (!response.ok) throw new Error("Error al cargar propiedades")
            const data = await response.json()
            console.log("Datos recibidos:", data)
            if (!data.success || !data.tipos_inmueble) {
                console.error("Datos de propiedades no válidos:", data)
                return
            }
            const createMenuItem = (tipo, isMobile = false) => {
                const icon = this.getIconForPropertyType(tipo)
                const formattedType = this.formatPropertyType(tipo)
                const menuItem = document.createElement("a")
                menuItem.href = `/TF/vistas/propiedades.html?tipo_inmueble=${encodeURIComponent(tipo)}&operacion=&distrito=`
                menuItem.className = isMobile
                ? "block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-[#037d44] hover:bg-gray-50"
                : "block px-4 py-3 text-sm text-gray-800 hover:bg-[#037d44] hover:text-white transition duration-300 whitespace-nowrap"
                menuItem.innerHTML = `<i class="fas ${icon} mr-3"></i>${formattedType}`
                return menuItem
            }
            const desktopMenu = document.querySelector("#propiedades-dropdown > div")
            const mobileMenu = document.getElementById("propiedades-mobile-submenu")
            if (desktopMenu) {
                desktopMenu.innerHTML = ""
                data.tipos_inmueble.forEach((tipo) => {
                    desktopMenu.appendChild(createMenuItem(tipo, false))
                })
            }
            if (mobileMenu) {
                mobileMenu.innerHTML = ""
                data.tipos_inmueble.forEach((tipo) => {
                    mobileMenu.appendChild(createMenuItem(tipo, true))
                })
            }
            window.tiposInmuebleDisponibles = data.tipos_inmueble
        } catch (error) {
            console.error("Error al cargar propiedades en el menú:", error)
        }
    }
    static getIconForPropertyType(type) {
        const typeLower = type.toLowerCase()
        const iconMap = {
            casa: "fa-house",
            departamento: "fa-building",
            terreno: "fa-map-marked-alt",
            local: "fa-store",
            oficina: "fa-building-columns",
            bodega: "fa-warehouse",
            chalet: "fa-home",
            duplex: "fa-house-user",
            penthouse: "fa-building-circle-check",
            lote: "fa-map-pin",
            "casa playa": "fa-umbrella-beach",
            finca: "fa-tractor",
        }
        return iconMap[typeLower] || "fa-home"
    }
    static formatPropertyType(type) {
        const specialCases = {
            'casa': 'Casas',
            'departamento': 'Departamentos',
            'terreno': 'Terrenos',
            'lote': 'Lotes',
            'local': 'Locales',
            'oficina': 'Oficinas',
            'bodega': 'Bodegas',
            'chalet': 'Chalets',
            'duplex': 'Duplex',
            'penthouse': 'Penthouses'
        };
        if (specialCases[type.toLowerCase()]) {
            return specialCases[type.toLowerCase()];
        }
        const lastChar = type.slice(-1).toLowerCase();
        if (lastChar === 'z') {
            return type.slice(0, -1) + 'ces';
        }
        else if (/[aeiouáéíóú]$/.test(lastChar)) {
            if (/[áéíóú]$/.test(lastChar)) {
                return type + 's';
            }
            return type + 's';
        }
        else if (lastChar !== 's') {
            return type + 'es';
        }
        else {
            return type;
        }
    }
    static getTiposInmueble() {
        return window.tiposInmuebleDisponibles || []
    }
    static async loadProyectosMenu() {
        try {
            const response = await fetch("/TF/api/cat-proy/cat-proy-ctrl.php")
            if (!response.ok) throw new Error("Error al cargar proyectos")
            const data = await response.json()
            if (!data.proyectos) return
            const usedIcons = new Set()
            const proyectosConIconos = data.proyectos.map(proyecto => {
                let icon = this.getIconForProject(proyecto.nombre)
                if (usedIcons.has(icon)) {
                    const allIcons = [
                    "fa-house", "fa-building-user", "fa-building-circle-check",
                    "fa-flag", "fa-mountain-city", "fa-house-circle-check",
                    "fa-project-diagram", "fa-city", "fa-tree",
                    "fa-map-marked-alt", "fa-building", "fa-store",
                    "fa-umbrella-beach", "fa-gem", "fa-house-user"
                    ]
                    icon = allIcons.find(i => !usedIcons.has(i)) || "fa-project-diagram"
                }
                usedIcons.add(icon)
                return {
                    ...proyecto,
                    icon: icon
                }
            })
            const createMenuItem = (proyecto, isMobile = false) => {
                const menuItem = document.createElement("a")
                menuItem.href = `/TF/vistas/proyectos/${proyecto.url}`
                menuItem.className = isMobile
                    ? "block px-3 py-2 rounded-md text-base font-medium text-gray-700 hover:text-[#037d44] hover:bg-gray-50"
                    : "block px-4 py-3 text-sm text-gray-800 hover:bg-[#037d44] hover:text-white transition duration-300 whitespace-nowrap"
                menuItem.innerHTML = `<i class="fas ${proyecto.icon} mr-3"></i>${proyecto.nombre}`
                return menuItem
            }
            const menuContainer = document.getElementById("proyectos-menu-items")
            if (menuContainer) {
                menuContainer.innerHTML = ""
                proyectosConIconos.forEach((proyecto) => {
                    menuContainer.appendChild(createMenuItem(proyecto))
                })
            }
            const mobileMenu = document.getElementById("proyectos-mobile-submenu")
            if (mobileMenu) {
                mobileMenu.innerHTML = ""
                proyectosConIconos.forEach((proyecto) => {
                    mobileMenu.appendChild(createMenuItem(proyecto, true))
                })
            }
        } catch (error) {
            console.error("Error al cargar proyectos en el menú:", error)
        }
    }
    static getIconForProject(projectName) {
        const normalized = projectName
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        const iconMap = [
            { keywords: ["techo", "casa", "vivienda"], icon: "fa-house-chimney-window" },
            { keywords: ["habilitacion", "urbano", "ciudad"], icon: "fa-city" },
            { keywords: ["campo", "rural", "chalet"], icon: "fa-tree" },
            { keywords: ["lote", "terreno", "parcela"], icon: "fa-map-marked-alt" },
            { keywords: ["edificio", "torre", "departamento"], icon: "fa-building" },
            { keywords: ["comercial", "local", "tienda"], icon: "fa-store" },
            { keywords: ["playa", "mar", "vacacional"], icon: "fa-umbrella-beach" },
            { keywords: ["premium", "lujo", "exclusivo"], icon: "fa-gem" },
            { keywords: ["residencial", "condominio"], icon: "fa-house-user" },
            { keywords: ["oficina", "corporativo"], icon: "fa-building-columns" },
            { keywords: ["industrial", "bodega"], icon: "fa-warehouse" },
            { keywords: ["ecologico", "sostenible"], icon: "fa-leaf" },
            { keywords: ["recreacional", "club"], icon: "fa-person-swimming" },
            { keywords: ["mirador", "vista"], icon: "fa-binoculars" },
            { keywords: ["seguridad", "protegido"], icon: "fa-shield-halved" },
        ]
        const matched = iconMap.find((item) => item.keywords.some((keyword) => normalized.includes(keyword)))
        return matched ? matched.icon : "fa-project-diagram"
    }
    static setupContactForm() {
        const contactForm = document.getElementById("contactForm")
        if (!contactForm) return
        this.setupRealTimeValidation()
        contactForm.addEventListener("submit", async (e) => {
            e.preventDefault()
            if (!this.validateForm(contactForm)) return
            await this.submitContactForm(contactForm)
        })
    }
    static setupRealTimeValidation() {
        document.getElementById("nombre")?.addEventListener("input", function () {
            this.value = this.value.replace(/[^A-Za-záéíóúÁÉÍÓÚñÑ\s]/g, "")
            const errorElement = document.getElementById("nombre-error")
            if (this.value.length === 0) {
                errorElement.textContent = "El nombre es requerido"
                errorElement.classList.remove("hidden")
            } else if (/[0-9]/.test(this.value)) {
                errorElement.textContent = "No se permiten números"
                errorElement.classList.remove("hidden")
            } else {
                errorElement.classList.add("hidden")
            }
        })
        document.getElementById("apellido")?.addEventListener("input", function () {
            this.value = this.value.replace(/[^A-Za-záéíóúÁÉÍÓÚñÑ\s]/g, "")
            const errorElement = document.getElementById("apellido-error")
            if (this.value.length === 0) {
                errorElement.textContent = "El apellido es requerido"
                errorElement.classList.remove("hidden")
            } else if (/[0-9]/.test(this.value)) {
                errorElement.textContent = "No se permiten números"
                errorElement.classList.remove("hidden")
            } else {
                errorElement.classList.add("hidden")
            }
        })
        document.getElementById("dni")?.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, "").slice(0, 8)
            const errorElement = document.getElementById("dni-error")
            errorElement.textContent = this.value.length === 8 ? "" : "DNI debe tener 8 dígitos"
            errorElement.classList.toggle("hidden", this.value.length === 8)
        })
        document.getElementById("telefono")?.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, "").slice(0, 9)
            const errorElement = document.getElementById("telefono-error")
            errorElement.textContent = this.value.length === 9 ? "" : "Teléfono debe tener 9 dígitos"
            errorElement.classList.toggle("hidden", this.value.length === 9)
        })
        document.getElementById("correo")?.addEventListener("blur", function () {
            const email = this.value.trim()
            const errorElement = document.getElementById("correo-error")
            if (!email) {
                errorElement.textContent = "El campo es requerido"
            } else if (!email.includes("@")) {
                errorElement.textContent = "Falta el símbolo @ en el correo"
            } else if (email.indexOf("@") === 0 || email.indexOf("@") === email.length - 1) {
                errorElement.textContent = "El @ no puede estar al inicio o final"
            } else if (!email.includes(".")) {
                errorElement.textContent = "Falta el punto en el dominio"
            } else if (email.split("@")[1].indexOf(".") === 0) {
                errorElement.textContent = "El dominio no puede empezar con punto"
            } else {
                errorElement.textContent = ""
            }
            errorElement.classList.toggle("hidden", !errorElement.textContent)
        })
        document.getElementById("tipo_consulta")?.addEventListener("change", function () {
            const errorElement = document.getElementById("tipo_consulta-error")
            if (this.value === "") {
                errorElement.textContent = "Seleccione un tipo de consulta"
                errorElement.classList.remove("hidden")
            } else {
                errorElement.classList.add("hidden")
            }
        })
        document.getElementById("mensaje")?.addEventListener("input", function () {
            const errorElement = document.getElementById("mensaje-error")
            if (this.value.length === 0) {
                errorElement.textContent = "El mensaje es requerido"
                errorElement.classList.remove("hidden")
            } else {
                errorElement.classList.add("hidden")
            }
        })
    }
    static validateForm(form) {
        let isValid = true
        const patronesOfensivos = [
            /(idiot|estúpid|estupid|imbecil|tont|pendej|mierd|caraj|jod|malparid|huev|bolud)[oa]s?/i,
            /(put|prostitut|zorrastr|pichul|maric|nini|foll|coñ|verg)/i,
            /(jod|ching|foll|pute)(er|ar|iendo|amos|asteis|aron)/i,
            /(hijo|hija) de (put|perr)/i,
            /(com|mam)(e|a|as) (mierd|verg|pichul)/i,
            /[p1]+\W*[i!]+\W*[t7]+\W*[o0]/i,
            /[m]+\W*[i!]+\W*[e3]+\W*[r]+\W*[d]+\W*[a4]/i
        ];
        const contieneLenguajeOfensivo = (texto) => {
            const textoNormalizado = texto
                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .replace(/[^a-z0-9]/gi, '');
            return patronesOfensivos.some(patron => 
                patron.test(textoNormalizado) || 
                patron.test(texto)
            );
        };
        const nombre = form.nombre.value.trim()
        if (nombre.length === 0) {
            this.showFieldError("nombre", "El nombre es requerido")
            isValid = false
        } else if (/[0-9]/.test(nombre)) {
            this.showFieldError("nombre", "No se permiten números")
            isValid = false
        }
        if (contieneLenguajeOfensivo(nombre)){
            this.showFieldError("nombre", "No se permiten groserías")
        }
        const apellido = form.apellido.value.trim()
        if (apellido.length === 0) {
            this.showFieldError("apellido", "El apellido es requerido")
            isValid = false
        } else if (/[0-9]/.test(apellido)) {
            this.showFieldError("apellido", "No se permiten números")
            isValid = false
        }
        if (contieneLenguajeOfensivo(apellido)){
            this.showFieldError("apellido", "No se permiten groserías")
        }
        if (!/^\d{8}$/.test(form.dni.value)) {
            this.showFieldError("dni", "DNI debe tener 8 dígitos")
            isValid = false
        }
        if (!/^\d{9}$/.test(form.telefono.value)) {
            this.showFieldError("telefono", "Teléfono debe tener 9 dígitos")
            isValid = false
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.correo.value)) {
            this.showFieldError("correo", "Correo inválido. Ejemplo: maria@dominio.com")
            isValid = false
        }
        if (form.tipo_consulta.value === "") {
            this.showFieldError("tipo_consulta", "Seleccione un tipo de consulta")
            isValid = false
        }
        if (form.mensaje.value.trim() === "") {
            this.showFieldError("mensaje", "El mensaje es requerido")
            isValid = false
        }
        if (contieneLenguajeOfensivo(form.mensaje.value.trim())){
            this.showFieldError("mensaje", "No se permiten groserías")
            isValid = false
        }
        return isValid
    }
    static showFieldError(fieldId, message) {
        const errorElement = document.getElementById(`${fieldId}-error`)
        errorElement.textContent = message
        errorElement.classList.remove("hidden")
        document.getElementById(fieldId).classList.add("border-red-500")
    }
    static async submitContactForm(form) {
        const formData = new FormData(form)
        const responseMessage = document.getElementById("responseMessage")
        responseMessage.classList.add("hidden")
        const submitBtn = form.querySelector('button[type="submit"]')
        const originalBtnText = submitBtn.innerHTML
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...'
        submitBtn.disabled = true
        // Obtener los datos del formulario para el mensaje personalizado
        const nombre = document.getElementById("nombre")?.value || ""
        const apellido = document.getElementById("apellido")?.value || ""
        const tipoConsulta = document.getElementById("tipo_consulta")?.value || ""
        const mensaje = document.getElementById("mensaje")?.value || ""
        try {
            const validacionResponse = await fetch("/TF/api/clie-contacto/clie_contacto.php?action=validar_cliente", {
                method: "POST",
                body: formData,
            })
            const validacionData = await validacionResponse.json()
            if (!validacionData.success) {
                if (validacionData.campo) {
                    const errorElement = document.getElementById(`${validacionData.campo}-error`)
                    if (errorElement) {
                        errorElement.textContent = validacionData.message
                        errorElement.classList.remove("hidden")
                    }
                }
                throw new Error(validacionData.message || "Datos duplicados")
            }
            const registroResponse = await fetch("/TF/api/clie-contacto/clie_contacto.php?action=registrar_cliente", {
                method: "POST",
                body: formData,
            })
            if (!registroResponse.ok) throw new Error("Error en el servidor")
            const registroData = await registroResponse.json()
            if (registroData.success) {
                this.showSuccessMessage(responseMessage, "Datos enviados correctamente. Redirigiendo a WhatsApp...")
                try {
                    const asesoresResponse = await fetch("/TF/api/clie-contacto/clie_contacto.php?action=obtener_asesores")
                    if (!asesoresResponse.ok) throw new Error("Error al obtener asesores")
                    const asesoresData = await asesoresResponse.json()
                    if (asesoresData.success && asesoresData.asesores?.length > 0) {
                        const asesor = asesoresData.asesores[0]
                        let parteConsulta = ""
                        switch (tipoConsulta) {
                            case "Compra de inmueble":
                                parteConsulta = " en la compra de un inmueble"
                                break
                            case "Alquiler de inmueble":
                                parteConsulta = " en el alquiler de un inmueble"
                                break
                            case "Venta de propiedad":
                                parteConsulta = " en la venta de una propiedad"
                                break
                            case "Compra de propiedad":
                                parteConsulta = " en la compra de una propiedad"
                                break
                            case "lotes en preventa":
                                parteConsulta = " en los lotes que se encuentran en preventa"
                                break
                            case "proyecto techo propio":
                                parteConsulta = " en el proyecto de Techo Propio"
                                break
                            case "otro":
                                parteConsulta = ""
                                break
                            default:
                                parteConsulta = " en servicios inmobiliarios"
                            }
                        // Construir mensaje personalizado
                        const mensajePersonalizado = `Hola ${asesor.nombre}. Soy ${nombre} ${apellido}.${
                            parteConsulta ? ` Estoy interesado(a)${parteConsulta}.` : ""
                        } ${mensaje}`
                        await this.registrarContacto(registroData.cliente_id, asesor.asesor_id)
                        const whatsappUrl = `https://wa.me/${asesor.telefono}?text=${encodeURIComponent(mensajePersonalizado)}`
                        window.open(whatsappUrl, "_blank")
                        // Limpiar formulario
                        form.reset()
                        setTimeout(() => {
                            this.showSuccessMessage(
                                responseMessage,
                                "¡Perfecto! Te hemos conectado con nuestro asesor. Revisa la ventana de WhatsApp que se abrió.",
                            )
                        }, 1000)
                    } else {
                        this.showWarningMessage(responseMessage, "No hay asesores disponibles en este momento.")
                    }
                } catch (asesoresError) {
                    console.error("Error al obtener asesores:", asesoresError)
                    this.showWarningMessage(responseMessage, "Error al cargar asesores. Por favor intente más tarde.")
                }
            } else {
                if (registroData.campo) {
                    const errorElement = document.getElementById(`${registroData.campo}-error`)
                    if (errorElement) {
                        errorElement.textContent = registroData.error || registroData.message
                        errorElement.classList.remove("hidden")
                    }
                }
            }
        } catch (error) {
            console.error("Error:", error)
            if (!error.message.includes("ya está registrado")) {
                this.showErrorMessage(responseMessage, "Error en el servidor. Por favor intente nuevamente.")
            }
        } finally {
            submitBtn.disabled = false
            submitBtn.innerHTML = originalBtnText
        }
    }
    static async registrarContacto(clienteId, asesorId) {
        try {
            const datos = {
                cliente_id: clienteId,
                asesor_id: asesorId,
            }
            const response = await fetch("/TF/api/clie-contacto/clie_contacto.php?action=registrar_contacto", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify(datos),
            })
            const data = await response.json()
            if (!data.success) {
                console.error("Error al registrar contacto:", data.error)
            }
        } catch (error) {
            console.error("Error al registrar contacto:", error)
        }
    }
    static showSuccessMessage(element, message) {
        element.textContent = message
        element.className = "mt-4 p-3 bg-green-100 text-green-700 rounded"
        element.classList.remove("hidden")
    }
    static showWarningMessage(element, message) {
        element.textContent = message
        element.className = "mt-4 p-3 bg-yellow-100 text-yellow-700 rounded"
        element.classList.remove("hidden")
    }
    static showErrorMessage(element, message) {
        element.textContent = message
        element.className = "mt-4 p-3 bg-red-100 text-red-700 rounded"
        element.classList.remove("hidden")
    }
    static setupEventListeners() {
        // Quitar wsp de contacto
        const openChatButton = document.getElementById("openChat")
        const isContactPage = window.location.pathname.includes("contacto.html")
        if (isContactPage) {
            openChatButton?.style && (openChatButton.style.display = "none")
        } else {
            new MutationObserver((mutations, obs) => {
                const modal = document.getElementById("customModal")
                const cancelBtn = document.getElementById("cancelButton")
                const acceptBtn = document.getElementById("acceptButton")
                if (modal && openChatButton) {
                    openChatButton.addEventListener("click", () => modal.classList.remove("hidden"))
                    cancelBtn?.addEventListener("click", () => modal.classList.add("hidden"))
                    acceptBtn?.addEventListener("click", () => (window.location.href = "contacto.html"))
                    obs.disconnect()
                }
            }).observe(document, { childList: true, subtree: true })
        }
        // mobilemenu
        const mobileMenuButton = document.getElementById("mobile-menu-button")
        const mobileMenu = document.getElementById("mobile-menu")
        if (mobileMenuButton && mobileMenu) {
            const svgIcon = mobileMenuButton.querySelector("svg")
            mobileMenuButton.addEventListener("click", () => {
                const isExpanded = mobileMenu.classList.toggle("max-h-0")
                mobileMenu.classList.toggle("max-h-screen", !isExpanded)
                if (svgIcon) {
                    svgIcon.classList.toggle("rotate-90")
                }
            })
            //Submenus
            const proyectosMobileBtn = document.getElementById("proyectos-mobile-btn")
            const propiedadesMobileBtn = document.getElementById("propiedades-mobile-btn")
            const proyectosSubmenu = document.getElementById("proyectos-mobile-submenu")
            const propiedadesSubmenu = document.getElementById("propiedades-mobile-submenu")
            if (proyectosMobileBtn && proyectosSubmenu) {
                const proyectosArrow = document.getElementById("proyectos-arrow")
                proyectosMobileBtn.addEventListener("click", () => {
                    proyectosSubmenu.classList.toggle("hidden")
                    if (proyectosArrow) proyectosArrow.classList.toggle("rotate-180")
                })
            }
            if (propiedadesMobileBtn && propiedadesSubmenu) {
                const propiedadesArrow = document.getElementById("propiedades-arrow")
                propiedadesMobileBtn.addEventListener("click", () => {
                    propiedadesSubmenu.classList.toggle("hidden")
                    if (propiedadesArrow) propiedadesArrow.classList.toggle("rotate-180")
                })
            }
            //Cerrar menú cuando se clicken links
            const mobileLinks = mobileMenu.querySelectorAll("a")
            mobileLinks.forEach((link) => {
                link.addEventListener("click", () => {
                mobileMenu.classList.add("max-h-0")
                mobileMenu.classList.remove("max-h-screen")
                if (svgIcon) svgIcon.classList.remove("rotate-90")
                if (proyectosSubmenu) proyectosSubmenu.classList.add("hidden")
                if (propiedadesSubmenu) propiedadesSubmenu.classList.add("hidden")
                const proyectosArrow = document.getElementById("proyectos-arrow")
                const propiedadesArrow = document.getElementById("propiedades-arrow")
                if (proyectosArrow) proyectosArrow.classList.remove("rotate-180")
                if (propiedadesArrow) propiedadesArrow.classList.remove("rotate-180")
                })
            })
        }
        // wspboton
        const customModal = document.getElementById("customModal")
        if (customModal) {
            const openChatButton = document.getElementById("openChat")
            const cancelButton = document.getElementById("cancelButton")
            const acceptButton = document.getElementById("acceptButton")
            if (openChatButton) {
                openChatButton.addEventListener("click", () => {
                    customModal.classList.remove("hidden")
                    customModal.classList.add("flex")
                })
            }
            if (cancelButton) {
                cancelButton.addEventListener("click", () => {
                    customModal.classList.add("hidden")
                    customModal.classList.remove("flex")
                })
            }
            if (acceptButton) {
                acceptButton.addEventListener("click", () => {
                    window.location.href = "contacto.html"
                })
            }
        }
        // teffi
        let lastScrollTop = 0
        const camaleonContainer = document.getElementById("camaleon-container")
        const menteffi = document.getElementById("mensaje-teffi")
        const footer = document.querySelector("footer")
        window.addEventListener("scroll", () => {
            const scrollTop = window.scrollY || document.documentElement.scrollTop
            const footerTop = footer.offsetTop
            const windowHeight = window.innerHeight
            if (scrollTop + windowHeight >= footerTop) {
                camaleonContainer.classList.remove("hidden")
                camaleonContainer.classList.remove("opacity-0")
            } else {
                camaleonContainer.classList.add("hidden")
                camaleonContainer.classList.add("opacity-0")
            }
            if (scrollTop < lastScrollTop) {
                camaleonContainer.classList.add("hidden")
                camaleonContainer.classList.add("opacity-0")
            }
            lastScrollTop = scrollTop <= 0 ? 0 : scrollTop
        })
        camaleonContainer.addEventListener("click", () => {
            camaleonContainer.classList.add("hidden")
            camaleonContainer.classList.add("opacity-0")
        })
        camaleonContainer.addEventListener("mouseenter", () => {
            if (!camaleonContainer.classList.contains("hidden")) {
                menteffi.classList.remove("opacity-0")
            }
        })
        camaleonContainer.addEventListener("mouseleave", () => {
            menteffi.classList.add("opacity-0")
        })
    }
}
// Función global para compatibilidad (aunque ya no se usa el modal)
function registrarContacto(clienteID, asesorID) {
    const datos = {
        cliente_id: clienteID,
        asesor_id: asesorID,
    }
    fetch("/TF/api/clie-contacto/clie_contacto.php?action=registrar_contacto", {
        method: "POST",
        headers: {
        "Content-Type": "application/json",
        },
        body: JSON.stringify(datos),
    })
    .then((response) => response.json())
    .then((data) => {
        if (!data.success) {
            console.error(data.error)
        }
    })
    .catch((error) => console.error("Error:", error))
}
document.addEventListener('DOMContentLoaded', () => {
    ComponentLoader.loadAll().then(() => {
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 800,
                easing: 'ease-in-out',
                once: true,
                offset: 120,
                delay: 100
            });
        }
    });
});