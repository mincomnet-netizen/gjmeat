(() => {
    const body = document.body;
    const mobileNavToggle = document.querySelector('[data-mobile-nav-toggle]');
    const mobileNavCloseButtons = document.querySelectorAll('[data-mobile-nav-close]');
    const mobileNav = document.getElementById('app-sidebar');

    function setMobileNavOpen(isOpen) {
        body.classList.toggle('mobile-nav-open', isOpen);
        if (mobileNavToggle) {
            mobileNavToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }

    if (mobileNavToggle && mobileNav) {
        mobileNavToggle.addEventListener('click', () => {
            setMobileNavOpen(!body.classList.contains('mobile-nav-open'));
        });

        mobileNavCloseButtons.forEach((button) => {
            button.addEventListener('click', () => setMobileNavOpen(false));
        });

        mobileNav.querySelectorAll('.nav-items a').forEach((link) => {
            link.addEventListener('click', () => setMobileNavOpen(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setMobileNavOpen(false);
            }
        });

        const desktopMediaQuery = window.matchMedia('(min-width: 961px)');
        const closeOnDesktop = (event) => {
            if (event.matches) {
                setMobileNavOpen(false);
            }
        };

        if (typeof desktopMediaQuery.addEventListener === 'function') {
            desktopMediaQuery.addEventListener('change', closeOnDesktop);
        } else if (typeof desktopMediaQuery.addListener === 'function') {
            desktopMediaQuery.addListener(closeOnDesktop);
        }
    }

    const scrollTopButton = document.querySelector('[data-scroll-top]');
    if (scrollTopButton) {
        function updateScrollTopButton() {
            scrollTopButton.classList.toggle('is-visible', window.scrollY > 240);
        }

        scrollTopButton.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth',
            });
        });

        window.addEventListener('scroll', updateScrollTopButton, { passive: true });
        updateScrollTopButton();
    }

    const passwordModal = document.querySelector('[data-password-modal]');
    const passwordModalOpenButtons = document.querySelectorAll('[data-password-modal-open]');
    const passwordModalCloseButtons = document.querySelectorAll('[data-password-modal-close]');
    if (passwordModal) {
        const firstPasswordInput = passwordModal.querySelector('input[name="current_password"]');

        function setPasswordModalOpen(isOpen) {
            passwordModal.classList.toggle('is-open', isOpen);
            passwordModal.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
            body.classList.toggle('password-modal-open', isOpen);

            if (isOpen && firstPasswordInput) {
                window.setTimeout(() => firstPasswordInput.focus(), 80);
            }
        }

        passwordModalOpenButtons.forEach((button) => {
            button.addEventListener('click', () => setPasswordModalOpen(true));
        });

        passwordModalCloseButtons.forEach((button) => {
            button.addEventListener('click', () => setPasswordModalOpen(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && passwordModal.classList.contains('is-open')) {
                setPasswordModalOpen(false);
            }
        });

        if (passwordModal.classList.contains('is-open')) {
            setPasswordModalOpen(true);
        }
    }

    const productMobileTabs = document.querySelector('[data-product-mobile-tabs]');
    if (productMobileTabs) {
        const productTabButtons = Array.from(productMobileTabs.querySelectorAll('[data-product-tab-button]'));
        const productTabPanels = Array.from(document.querySelectorAll('[data-product-tab-panel]'));
        const productWorkArea = productMobileTabs.closest('.work-area');

        function setProductTab(activeTab, shouldScroll) {
            productTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-product-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            productTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-product-tab-panel') === activeTab);
            });

            if (shouldScroll && productWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                productWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialProductTab = productTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-product-tab-button') || 'list';
        setProductTab(initialProductTab, false);

        productTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setProductTab(button.getAttribute('data-product-tab-button') || 'list', true);
            });
        });
    }

    const excelMobileTabs = document.querySelector('[data-excel-mobile-tabs]');
    if (excelMobileTabs) {
        const excelTabButtons = Array.from(excelMobileTabs.querySelectorAll('[data-excel-tab-button]'));
        const excelTabPanels = Array.from(document.querySelectorAll('[data-excel-tab-panel]'));
        const excelUploadPanel = document.querySelector('[data-excel-upload-panel]');
        const excelWorkArea = excelMobileTabs.closest('.work-area');

        function setExcelTab(activeTab, shouldScroll) {
            excelTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-excel-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            excelTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-excel-tab-panel') === activeTab);
            });

            if (excelUploadPanel) {
                excelUploadPanel.classList.toggle('is-active', activeTab !== 'history');
            }

            if (shouldScroll && excelWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                excelWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialExcelTab = excelTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-excel-tab-button') || 'history';
        setExcelTab(initialExcelTab, false);

        excelTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setExcelTab(button.getAttribute('data-excel-tab-button') || 'history', true);
            });
        });
    }

    const employeeMobileTabs = document.querySelector('[data-employee-mobile-tabs]');
    if (employeeMobileTabs) {
        const employeeTabButtons = Array.from(employeeMobileTabs.querySelectorAll('[data-employee-tab-button]'));
        const employeeTabPanels = Array.from(document.querySelectorAll('[data-employee-tab-panel]'));
        const employeeTabLinks = Array.from(document.querySelectorAll('[data-employee-tab-link]'));
        const employeeWorkArea = employeeMobileTabs.closest('.work-area');

        function setEmployeeTab(activeTab, shouldScroll) {
            employeeTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-employee-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            employeeTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-employee-tab-panel') === activeTab);
            });

            if (shouldScroll && employeeWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                employeeWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialEmployeeTab = employeeTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-employee-tab-button') || 'list';
        setEmployeeTab(initialEmployeeTab, false);

        employeeTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setEmployeeTab(button.getAttribute('data-employee-tab-button') || 'list', true);
            });
        });

        employeeTabLinks.forEach((link) => {
            link.addEventListener('click', (event) => {
                const targetTab = link.getAttribute('data-employee-tab-link') || 'list';
                if (window.matchMedia('(max-width: 640px)').matches) {
                    event.preventDefault();
                    setEmployeeTab(targetTab, true);
                }
            });
        });
    }

    const userMobileTabs = document.querySelector('[data-user-mobile-tabs]');
    if (userMobileTabs) {
        const userTabButtons = Array.from(userMobileTabs.querySelectorAll('[data-user-tab-button]'));
        const userTabPanels = Array.from(document.querySelectorAll('[data-user-tab-panel]'));
        const userWorkArea = userMobileTabs.closest('.work-area');

        function setUserTab(activeTab, shouldScroll) {
            userTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-user-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            userTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-user-tab-panel') === activeTab);
            });

            if (shouldScroll && userWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                userWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialUserTab = userTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-user-tab-button') || 'list';
        setUserTab(initialUserTab, false);

        userTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setUserTab(button.getAttribute('data-user-tab-button') || 'list', true);
            });
        });
    }

    const roleMobileTabs = document.querySelector('[data-role-mobile-tabs]');
    if (roleMobileTabs) {
        const roleTabButtons = Array.from(roleMobileTabs.querySelectorAll('[data-role-tab-button]'));
        const roleTabPanels = Array.from(document.querySelectorAll('[data-role-tab-panel]'));
        const roleWorkArea = roleMobileTabs.closest('.work-area');

        function setRoleTab(activeTab, shouldScroll) {
            roleTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-role-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            roleTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-role-tab-panel') === activeTab);
            });

            if (shouldScroll && roleWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                roleWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialRoleTab = roleTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-role-tab-button') || 'list';
        setRoleTab(initialRoleTab, false);

        roleTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setRoleTab(button.getAttribute('data-role-tab-button') || 'list', true);
            });
        });
    }

    const menuManagementTabs = document.querySelector('[data-menu-management-tabs]');
    if (menuManagementTabs) {
        const menuManagementTabButtons = Array.from(menuManagementTabs.querySelectorAll('[data-menu-management-tab-button]'));
        const menuManagementTabPanels = Array.from(document.querySelectorAll('[data-menu-management-tab-panel]'));
        const menuManagementWorkArea = menuManagementTabs.closest('.work-area');

        function setMenuManagementTab(activeTab, shouldScroll) {
            menuManagementTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-menu-management-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            menuManagementTabPanels.forEach((panel) => {
                const panelTabs = (panel.getAttribute('data-menu-management-tab-panel') || '').split(/\s+/);
                panel.classList.toggle('is-active', panelTabs.includes(activeTab));
            });

            if (shouldScroll && menuManagementWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                menuManagementWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialMenuManagementTab = menuManagementTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-menu-management-tab-button') || 'list';
        setMenuManagementTab(initialMenuManagementTab, false);

        menuManagementTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setMenuManagementTab(button.getAttribute('data-menu-management-tab-button') || 'list', true);
            });
        });
    }

    const codeManagementTabs = document.querySelector('[data-code-management-tabs]');
    if (codeManagementTabs) {
        const codeManagementTabButtons = Array.from(codeManagementTabs.querySelectorAll('[data-code-management-tab-button]'));
        const codeManagementTabPanels = Array.from(document.querySelectorAll('[data-code-management-tab-panel]'));
        const codeManagementWorkArea = codeManagementTabs.closest('.work-area');

        function setCodeManagementTab(activeTab, shouldScroll) {
            codeManagementTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-code-management-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            codeManagementTabPanels.forEach((panel) => {
                const panelTabs = (panel.getAttribute('data-code-management-tab-panel') || '').split(/\s+/);
                panel.classList.toggle('is-active', panelTabs.includes(activeTab));
            });

            if (shouldScroll && codeManagementWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                codeManagementWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialCodeManagementTab = codeManagementTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-code-management-tab-button') || 'list';
        setCodeManagementTab(initialCodeManagementTab, false);

        codeManagementTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setCodeManagementTab(button.getAttribute('data-code-management-tab-button') || 'list', true);
            });
        });
    }

    const costHistoryMobileTabs = document.querySelector('[data-cost-history-mobile-tabs]');
    if (costHistoryMobileTabs) {
        const costHistoryTabButtons = Array.from(costHistoryMobileTabs.querySelectorAll('[data-cost-history-tab-button]'));
        const costHistoryTabPanels = Array.from(document.querySelectorAll('[data-cost-history-tab-panel]'));
        const costHistoryWorkArea = costHistoryMobileTabs.closest('.work-area');

        function setCostHistoryTab(activeTab, shouldScroll) {
            costHistoryTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-cost-history-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            costHistoryTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-cost-history-tab-panel') === activeTab);
            });

            if (shouldScroll && costHistoryWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                costHistoryWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialCostHistoryTab = costHistoryTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-cost-history-tab-button') || 'list';
        setCostHistoryTab(initialCostHistoryTab, false);

        costHistoryTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setCostHistoryTab(button.getAttribute('data-cost-history-tab-button') || 'list', true);
            });
        });
    }

    const signupRequestMobileTabs = document.querySelector('[data-signup-request-mobile-tabs]');
    if (signupRequestMobileTabs) {
        const signupRequestTabButtons = Array.from(signupRequestMobileTabs.querySelectorAll('[data-signup-request-tab-button]'));
        const signupRequestTabPanels = Array.from(document.querySelectorAll('[data-signup-request-tab-panel]'));
        const signupRequestWorkArea = signupRequestMobileTabs.closest('.work-area');

        function setSignupRequestTab(activeTab, shouldScroll) {
            signupRequestTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-signup-request-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            signupRequestTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-signup-request-tab-panel') === activeTab);
            });

            if (shouldScroll && signupRequestWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                signupRequestWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialSignupRequestTab = signupRequestTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-signup-request-tab-button') || 'list';
        setSignupRequestTab(initialSignupRequestTab, false);

        signupRequestTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setSignupRequestTab(button.getAttribute('data-signup-request-tab-button') || 'list', true);
            });
        });
    }

    const vendorMobileTabs = document.querySelector('[data-vendor-mobile-tabs]');
    if (vendorMobileTabs) {
        const vendorTabButtons = Array.from(vendorMobileTabs.querySelectorAll('[data-vendor-tab-button]'));
        const vendorTabPanels = Array.from(document.querySelectorAll('[data-vendor-tab-panel]'));
        const vendorWorkArea = vendorMobileTabs.closest('.work-area');

        function setVendorTab(activeTab, shouldScroll) {
            vendorTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-vendor-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            vendorTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-vendor-tab-panel') === activeTab);
            });

            if (shouldScroll && vendorWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                vendorWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialVendorTab = vendorTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-vendor-tab-button') || 'list';
        setVendorTab(initialVendorTab, false);

        vendorTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setVendorTab(button.getAttribute('data-vendor-tab-button') || 'list', true);
            });
        });
    }

    const purchaseMobileTabs = document.querySelector('[data-purchase-mobile-tabs]');
    if (purchaseMobileTabs) {
        const purchaseTabButtons = Array.from(purchaseMobileTabs.querySelectorAll('[data-purchase-tab-button]'));
        const purchaseTabPanels = Array.from(document.querySelectorAll('[data-purchase-tab-panel]'));
        const purchaseWorkArea = purchaseMobileTabs.closest('.work-area');

        function setPurchaseTab(activeTab, shouldScroll) {
            purchaseTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-purchase-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            purchaseTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-purchase-tab-panel') === activeTab);
            });

            if (shouldScroll && purchaseWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                purchaseWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialPurchaseTab = purchaseTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-purchase-tab-button') || 'list';
        setPurchaseTab(initialPurchaseTab, false);

        purchaseTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setPurchaseTab(button.getAttribute('data-purchase-tab-button') || 'list', true);
            });
        });
    }

    const cashbookMobileTabs = document.querySelector('[data-cashbook-mobile-tabs]');
    if (cashbookMobileTabs) {
        const cashbookTabButtons = Array.from(cashbookMobileTabs.querySelectorAll('[data-cashbook-tab-button]'));
        const cashbookTabPanels = Array.from(document.querySelectorAll('[data-cashbook-tab-panel]'));
        const cashbookWorkArea = cashbookMobileTabs.closest('.work-area');

        function setCashbookTab(activeTab, shouldScroll) {
            cashbookTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-cashbook-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            cashbookTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-cashbook-tab-panel') === activeTab);
            });

            if (shouldScroll && cashbookWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                cashbookWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialCashbookTab = cashbookTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-cashbook-tab-button') || 'list';
        setCashbookTab(initialCashbookTab, false);

        cashbookTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setCashbookTab(button.getAttribute('data-cashbook-tab-button') || 'list', true);
            });
        });
    }

    const expenseMobileTabs = document.querySelector('[data-expense-mobile-tabs]');
    if (expenseMobileTabs) {
        const expenseTabButtons = Array.from(expenseMobileTabs.querySelectorAll('[data-expense-tab-button]'));
        const expenseTabPanels = Array.from(document.querySelectorAll('[data-expense-tab-panel]'));
        const expenseWorkArea = expenseMobileTabs.closest('.work-area');

        function setExpenseTab(activeTab, shouldScroll) {
            expenseTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-expense-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            expenseTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-expense-tab-panel') === activeTab);
            });

            if (shouldScroll && expenseWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                expenseWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialExpenseTab = expenseTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-expense-tab-button') || 'list';
        setExpenseTab(initialExpenseTab, false);

        expenseTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setExpenseTab(button.getAttribute('data-expense-tab-button') || 'list', true);
            });
        });
    }

    const menuReportMobileTabs = document.querySelector('[data-menu-report-mobile-tabs]');
    if (menuReportMobileTabs) {
        const menuReportTabButtons = Array.from(menuReportMobileTabs.querySelectorAll('[data-menu-report-tab-button]'));
        const menuReportTabPanels = Array.from(document.querySelectorAll('[data-menu-report-tab-panel]'));
        const menuReportWorkArea = menuReportMobileTabs.closest('.work-area');

        function setMenuReportTab(activeTab, shouldScroll) {
            menuReportTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-menu-report-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            menuReportTabPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-menu-report-tab-panel') === activeTab);
            });

            if (shouldScroll) {
                window.setTimeout(() => window.dispatchEvent(new Event('resize')), 0);
            }

            if (shouldScroll && menuReportWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                menuReportWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialMenuReportTab = menuReportTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-menu-report-tab-button') || 'top-menu';
        setMenuReportTab(initialMenuReportTab, false);

        menuReportTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setMenuReportTab(button.getAttribute('data-menu-report-tab-button') || 'top-menu', true);
            });
        });
    }

    const foodCostMobileTabs = document.querySelector('[data-food-cost-mobile-tabs]');
    if (foodCostMobileTabs) {
        const foodCostTabButtons = Array.from(foodCostMobileTabs.querySelectorAll('[data-food-cost-tab-button]'));
        const foodCostReportBoard = document.querySelector('.food-cost-report-board');
        const foodCostDetailSection = document.querySelector('.food-cost-detail-section');
        const foodCostPanels = [
            ...Array.from(foodCostReportBoard?.children || []),
            ...(foodCostDetailSection ? [foodCostDetailSection] : []),
        ];
        const foodCostTabNames = ['rank', 'margin', 'category', 'insight', 'detail'];
        const foodCostWorkArea = foodCostMobileTabs.closest('.work-area');

        foodCostPanels.forEach((panel, index) => {
            const tabName = foodCostTabNames[index];
            if (!tabName) {
                return;
            }
            panel.classList.add('food-cost-tab-panel');
            panel.setAttribute('data-food-cost-tab-panel', tabName);
        });

        function setFoodCostTab(activeTab, shouldScroll) {
            foodCostTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-food-cost-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            foodCostPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-food-cost-tab-panel') === activeTab);
            });

            if (shouldScroll) {
                window.setTimeout(() => window.dispatchEvent(new Event('resize')), 0);
            }

            if (shouldScroll && foodCostWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                foodCostWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialFoodCostTab = foodCostTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-food-cost-tab-button') || 'rank';
        setFoodCostTab(initialFoodCostTab, false);

        foodCostTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setFoodCostTab(button.getAttribute('data-food-cost-tab-button') || 'rank', true);
            });
        });
    }

    const integratedStatsMobileTabs = document.querySelector('[data-integrated-stats-mobile-tabs]');
    if (integratedStatsMobileTabs) {
        const integratedStatsTabButtons = Array.from(integratedStatsMobileTabs.querySelectorAll('[data-integrated-stats-tab-button]'));
        const integratedStatsReportBoard = document.querySelector('.integrated-stats-board');
        const integratedStatsRows = Array.from(document.querySelectorAll('.integrated-stats-table .integrated-stats-row'));
        const integratedStatsPanels = [
            ...Array.from(integratedStatsReportBoard?.children || []),
            ...integratedStatsRows,
        ];
        const integratedStatsTabNames = ['flow', 'composition', 'gauge', 'purchase'];
        const integratedStatsWorkArea = integratedStatsMobileTabs.closest('.work-area');

        Array.from(integratedStatsReportBoard?.children || []).forEach((panel, index) => {
            const tabName = integratedStatsTabNames[index];
            if (!tabName) {
                return;
            }
            panel.classList.add('integrated-stats-tab-panel');
            panel.setAttribute('data-integrated-stats-tab-panel', tabName);
        });

        integratedStatsRows.forEach((row) => {
            row.classList.add('integrated-stats-tab-panel');
            row.setAttribute('data-integrated-stats-tab-panel', 'restaurants');
        });

        function setIntegratedStatsTab(activeTab, shouldScroll) {
            integratedStatsTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-integrated-stats-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            integratedStatsPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-integrated-stats-tab-panel') === activeTab);
            });

            if (shouldScroll) {
                window.setTimeout(() => window.dispatchEvent(new Event('resize')), 0);
            }

            if (shouldScroll && integratedStatsWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                integratedStatsWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialIntegratedStatsTab = integratedStatsTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-integrated-stats-tab-button') || 'flow';
        setIntegratedStatsTab(initialIntegratedStatsTab, false);

        integratedStatsTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setIntegratedStatsTab(button.getAttribute('data-integrated-stats-tab-button') || 'flow', true);
            });
        });
    }

    const salesReportMobileTabs = document.querySelector('[data-sales-report-mobile-tabs]');
    if (salesReportMobileTabs) {
        const salesReportTabButtons = Array.from(salesReportMobileTabs.querySelectorAll('[data-sales-report-tab-button]'));
        const salesReportBoard = document.querySelector('.sales-report-board');
        const salesReportPanels = Array.from(salesReportBoard?.children || []);
        const salesReportTabNames = ['restaurants', 'trend', 'share', 'weekday', 'insight'];
        const salesReportWorkArea = salesReportMobileTabs.closest('.work-area');

        salesReportPanels.forEach((panel, index) => {
            const tabName = salesReportTabNames[index];
            if (!tabName) {
                return;
            }
            panel.classList.add('sales-report-tab-panel');
            panel.setAttribute('data-sales-report-tab-panel', tabName);
        });

        function setSalesReportTab(activeTab, shouldScroll) {
            salesReportTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-sales-report-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            salesReportPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-sales-report-tab-panel') === activeTab);
            });

            if (shouldScroll) {
                window.setTimeout(() => window.dispatchEvent(new Event('resize')), 0);
            }

            if (shouldScroll && salesReportWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                salesReportWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialSalesReportTab = salesReportTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-sales-report-tab-button') || 'restaurants';
        setSalesReportTab(initialSalesReportTab, false);

        salesReportTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setSalesReportTab(button.getAttribute('data-sales-report-tab-button') || 'restaurants', true);
            });
        });
    }

    const employeeStatsMobileTabs = document.querySelector('[data-employee-stats-mobile-tabs]');
    if (employeeStatsMobileTabs) {
        const employeeStatsTabButtons = Array.from(employeeStatsMobileTabs.querySelectorAll('[data-employee-stats-tab-button]'));
        const employeeReportBoard = document.querySelector('.employee-report-board');
        const employeeStatsDetailHead = document.querySelector('.employee-stats-detail-head');
        const employeeStatsRows = Array.from(document.querySelectorAll('.employee-stats-table .employee-stats-row'));
        const employeeStatsPanels = [
            ...Array.from(employeeReportBoard?.children || []),
            ...(employeeStatsDetailHead ? [employeeStatsDetailHead] : []),
            ...employeeStatsRows,
        ];
        const employeeStatsTabNames = ['ranking', 'share', 'efficiency', 'insight'];
        const employeeStatsWorkArea = employeeStatsMobileTabs.closest('.work-area');

        Array.from(employeeReportBoard?.children || []).forEach((panel, index) => {
            const tabName = employeeStatsTabNames[index];
            if (!tabName) {
                return;
            }
            panel.classList.add('employee-stats-tab-panel');
            panel.setAttribute('data-employee-stats-tab-panel', tabName);
        });

        if (employeeStatsDetailHead) {
            employeeStatsDetailHead.classList.add('employee-stats-tab-panel');
            employeeStatsDetailHead.setAttribute('data-employee-stats-tab-panel', 'detail');
        }

        employeeStatsRows.forEach((row) => {
            row.classList.add('employee-stats-tab-panel');
            row.setAttribute('data-employee-stats-tab-panel', 'detail');
        });

        function setEmployeeStatsTab(activeTab, shouldScroll) {
            employeeStatsTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-employee-stats-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            employeeStatsPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-employee-stats-tab-panel') === activeTab);
            });

            if (shouldScroll) {
                window.setTimeout(() => window.dispatchEvent(new Event('resize')), 0);
            }

            if (shouldScroll && employeeStatsWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                employeeStatsWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialEmployeeStatsTab = employeeStatsTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-employee-stats-tab-button') || 'ranking';
        setEmployeeStatsTab(initialEmployeeStatsTab, false);

        employeeStatsTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setEmployeeStatsTab(button.getAttribute('data-employee-stats-tab-button') || 'ranking', true);
            });
        });
    }

    const expenseRatioMobileTabs = document.querySelector('[data-expense-ratio-mobile-tabs]');
    if (expenseRatioMobileTabs) {
        const expenseRatioTabButtons = Array.from(expenseRatioMobileTabs.querySelectorAll('[data-expense-ratio-tab-button]'));
        const expenseRatioReportBoard = document.querySelector('.expense-ratio-report-board');
        const expenseRatioDetailPanels = Array.from(document.querySelectorAll('.expense-ratio-table .expense-ratio-accordion'));
        const expenseRatioTotalPanels = Array.from(document.querySelectorAll('.expense-ratio-table .expense-ratio-row.purchase-ledger-total-row'));
        const expenseRatioPanels = [
            ...Array.from(expenseRatioReportBoard?.children || []),
            ...expenseRatioDetailPanels,
            ...expenseRatioTotalPanels,
        ];
        const expenseRatioTabNames = ['accounts', 'restaurants', 'composition', 'type', 'insight'];
        const expenseRatioWorkArea = expenseRatioMobileTabs.closest('.work-area');

        Array.from(expenseRatioReportBoard?.children || []).forEach((panel, index) => {
            const tabName = expenseRatioTabNames[index];
            if (!tabName) {
                return;
            }
            panel.classList.add('expense-ratio-tab-panel');
            panel.setAttribute('data-expense-ratio-tab-panel', tabName);
        });

        [...expenseRatioDetailPanels, ...expenseRatioTotalPanels].forEach((panel) => {
            panel.classList.add('expense-ratio-tab-panel');
            panel.setAttribute('data-expense-ratio-tab-panel', 'detail');
        });

        function setExpenseRatioTab(activeTab, shouldScroll) {
            expenseRatioTabButtons.forEach((button) => {
                const isActive = button.getAttribute('data-expense-ratio-tab-button') === activeTab;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
            });

            expenseRatioPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-expense-ratio-tab-panel') === activeTab);
            });

            if (shouldScroll) {
                window.setTimeout(() => window.dispatchEvent(new Event('resize')), 0);
            }

            if (shouldScroll && expenseRatioWorkArea && window.matchMedia('(max-width: 640px)').matches) {
                expenseRatioWorkArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const initialExpenseRatioTab = expenseRatioTabButtons.find((button) => button.classList.contains('active'))?.getAttribute('data-expense-ratio-tab-button') || 'accounts';
        setExpenseRatioTab(initialExpenseRatioTab, false);

        expenseRatioTabButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setExpenseRatioTab(button.getAttribute('data-expense-ratio-tab-button') || 'accounts', true);
            });
        });
    }

    const storageKey = 'gjmeat.nav.collapsed';
    const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
    const collapsed = new Set(Array.isArray(saved) ? saved : []);

    function save() {
        localStorage.setItem(storageKey, JSON.stringify([...collapsed]));
    }

    document.querySelectorAll('[data-nav-group]').forEach((group) => {
        const id = group.getAttribute('data-nav-group');
        const toggle = group.querySelector('.nav-group-toggle');
        if (!id || !toggle) {
            return;
        }

        const hasActiveLink = Boolean(group.querySelector('.nav-items a.active'));

        if (collapsed.has(id) && !hasActiveLink) {
            group.classList.remove('open');
            group.classList.add('collapsed');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', () => {
            const isCollapsed = group.classList.toggle('collapsed');
            group.classList.toggle('open', !isCollapsed);
            toggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');

            if (isCollapsed) {
                collapsed.add(id);
            } else {
                collapsed.delete(id);
            }
            save();
        });
    });

    const treeStorageKey = 'gjmeat.menuTree.collapsed';
    const savedTree = JSON.parse(localStorage.getItem(treeStorageKey) || '[]');
    const collapsedTree = new Set(Array.isArray(savedTree) ? savedTree : []);

    function saveTree() {
        localStorage.setItem(treeStorageKey, JSON.stringify([...collapsedTree]));
    }

    document.querySelectorAll('[data-menu-tree-group]').forEach((group) => {
        const id = group.getAttribute('data-menu-tree-group');
        const toggle = group.querySelector('.tree-toggle');
        if (!id || !toggle) {
            return;
        }

        const children = document.querySelectorAll(`[data-menu-tree-child="${id}"]`);

        function setCollapsed(isCollapsed) {
            group.classList.toggle('is-collapsed', isCollapsed);
            toggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            children.forEach((child) => {
                child.classList.toggle('is-collapsed', isCollapsed);
            });
        }

        setCollapsed(collapsedTree.has(id));

        toggle.addEventListener('click', () => {
            const isCollapsed = !group.classList.contains('is-collapsed');
            setCollapsed(isCollapsed);

            if (isCollapsed) {
                collapsedTree.add(id);
            } else {
                collapsedTree.delete(id);
            }
            saveTree();
        });
    });

    document.querySelectorAll('[data-pay-preset-select]').forEach((select) => {
        const form = select.closest('form');
        if (!form) {
            return;
        }

        const fieldMap = {
            employmentType: 'employment_type',
            salaryType: 'salary_type',
            hourlyWage: 'hourly_wage',
            weeklySalary: 'weekly_salary',
            dailySalary: 'daily_salary',
            monthlySalary: 'monthly_salary',
            effectiveDate: 'pay_effective_date',
            allowanceName: 'allowance_name',
            allowanceAmount: 'allowance_amount',
        };

        select.addEventListener('change', () => {
            const option = select.selectedOptions[0];
            if (!option || !option.value) {
                return;
            }

            Object.entries(fieldMap).forEach(([dataKey, fieldName]) => {
                if (!(dataKey in option.dataset)) {
                    return;
                }

                const field = form.elements[fieldName];
                if (field) {
                    field.value = option.dataset[dataKey] || '';
                    field.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });
    });

    document.querySelectorAll('[data-auto-submit-filter]').forEach((form) => {
        let submitTimer = null;

        function submitFilter() {
            window.clearTimeout(submitTimer);
            submitTimer = window.setTimeout(() => {
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                    return;
                }

                form.submit();
            }, 80);
        }

        form.querySelectorAll('select, input[type="date"]').forEach((field) => {
            field.addEventListener('change', submitFilter);
        });
    });

    document.querySelectorAll([
        '.login-form label input',
        '.login-form label select',
        '.login-form label textarea',
        '.signup-form label input',
        '.signup-form label select',
        '.signup-form label textarea',
        '.admin-form label input',
        '.admin-form label select',
        '.admin-form label textarea',
    ].join(', ')).forEach((field) => {
        const label = field.closest('label');
        if (!label || label.classList.contains('switch-control')) {
            return;
        }

        const tagName = field.tagName.toLowerCase();
        const fieldType = (field.getAttribute('type') || '').toLowerCase();
        const alwaysFloatingTypes = new Set(['date', 'time', 'file', 'hidden']);
        const alwaysFloating = tagName === 'select' || alwaysFloatingTypes.has(fieldType);

        if (tagName === 'textarea') {
            label.classList.add('has-floating-textarea');
        }

        function updateFloatingLabel(forceFloating) {
            const hasValue = fieldType === 'file'
                ? field.files && field.files.length > 0
                : String(field.value || '').trim() !== '';
            label.classList.toggle('is-floating', Boolean(forceFloating) || alwaysFloating || hasValue);
        }

        updateFloatingLabel(false);
        field.addEventListener('focus', () => updateFloatingLabel(true));
        field.addEventListener('blur', () => updateFloatingLabel(false));
        field.addEventListener('input', () => updateFloatingLabel(field === document.activeElement));
        field.addEventListener('change', () => updateFloatingLabel(field === document.activeElement));
    });

    document.querySelectorAll('[data-file-dropzone]').forEach((dropzone) => {
        const input = dropzone.querySelector('input[type="file"]');
        const fileName = dropzone.querySelector('[data-file-name]');
        if (!input || !fileName) {
            return;
        }

        function updateFileName() {
            const file = input.files && input.files[0] ? input.files[0] : null;
            dropzone.classList.toggle('has-file', Boolean(file));
            fileName.textContent = file ? file.name : '선택된 파일 없음 · .xlsx만 가능';
        }

        input.addEventListener('change', updateFileName);

        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });

        dropzone.addEventListener('drop', (event) => {
            const files = event.dataTransfer && event.dataTransfer.files;
            if (!files || !files.length) {
                return;
            }
            input.files = files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });

        updateFileName();
    });

    document.querySelectorAll('[data-menu-report-full-list]').forEach((list) => {
        const section = list.closest('.menu-report-full-section');
        const buttons = section ? [...section.querySelectorAll('[data-menu-report-sort]')] : [];
        const formatter = new Intl.NumberFormat('ko-KR');

        function sortRows(sortKey) {
            const rows = [...list.querySelectorAll('[data-menu-report-full-row]')];
            rows.sort((left, right) => {
                const leftValue = Number(left.dataset[sortKey] || 0);
                const rightValue = Number(right.dataset[sortKey] || 0);
                if (rightValue !== leftValue) {
                    return rightValue - leftValue;
                }

                return Number(left.dataset.originalRank || 0) - Number(right.dataset.originalRank || 0);
            });

            rows.forEach((row, index) => {
                const rank = row.querySelector('.menu-report-full-rank');
                if (rank) {
                    rank.textContent = formatter.format(index + 1);
                }
                list.appendChild(row);
            });

            buttons.forEach((button) => {
                button.classList.toggle('active', button.getAttribute('data-menu-report-sort') === sortKey);
            });
        }

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const sortKey = button.getAttribute('data-menu-report-sort') || 'sales';
                sortRows(sortKey);
            });
        });
    });

    document.querySelectorAll('[data-menu-sales-list]').forEach((list) => {
        const panel = list.closest('.panel');
        const buttons = panel ? [...panel.querySelectorAll('[data-menu-sales-sort]')] : [];

        function sortRows(sortKey) {
            const rows = [...list.querySelectorAll('[data-menu-sales-row]')];
            rows.sort((left, right) => {
                const leftValue = Number(left.dataset[sortKey] || 0);
                const rightValue = Number(right.dataset[sortKey] || 0);
                if (rightValue !== leftValue) {
                    return rightValue - leftValue;
                }

                return Number(left.dataset.originalRank || 0) - Number(right.dataset.originalRank || 0);
            });

            rows.forEach((row) => list.appendChild(row));
            buttons.forEach((button) => {
                button.classList.toggle('active', button.getAttribute('data-menu-sales-sort') === sortKey);
            });
        }

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                sortRows(button.getAttribute('data-menu-sales-sort') || 'amount');
            });
        });
    });

    const googlePieCharts = [...document.querySelectorAll('[data-google-pie-chart], [data-google-donut-chart]')];
    if (googlePieCharts.length) {
        const chartPalette = [
            '#315f3d', '#c59b47', '#4d8a68', '#b0554a', '#7a9e5f', '#6d7f96',
            '#9d7a48', '#607da0', '#8c7956', '#d0a856', '#789b5f', '#bd6a61',
        ];
        let googleChartsReady = false;
        let googleChartsLoadStarted = false;

        function readGooglePieConfig(element) {
            const selector = element.hasAttribute('data-google-donut-chart')
                ? `[data-google-donut-data="${element.id}"]`
                : `[data-google-pie-data="${element.id}"]`;
            const script = document.querySelector(selector);
            if (!script) {
                return null;
            }

            try {
                return JSON.parse(script.textContent || '{}');
            } catch (error) {
                return null;
            }
        }

        function chartReadyContainer(element) {
            return element.closest('.google-donut-shell') || element.closest('.employee-pie-card') || element.parentElement;
        }

        function drawGooglePieCharts() {
            if (!window.google || !google.visualization || !google.visualization.PieChart) {
                return;
            }

            googleChartsReady = true;
            googlePieCharts.forEach((element) => {
                const config = readGooglePieConfig(element) || {};
                const rows = Array.isArray(config.rows) ? config.rows : [];
                const readyContainer = chartReadyContainer(element);
                if (!rows.length) {
                    readyContainer?.classList.add('is-chart-ready');
                    return;
                }

                const data = new google.visualization.DataTable();
                data.addColumn('string', '항목');
                data.addColumn('number', '금액');
                data.addColumn({ type: 'string', role: 'tooltip' });
                rows.forEach((row) => {
                    data.addRow([
                        String(row.label || '-'),
                        Number(row.value || 0),
                        String(row.tooltip || row.label || '-'),
                    ]);
                });

                const rowColors = rows.map((row, index) => row.color || chartPalette[index % chartPalette.length]);
                const isDonut = element.hasAttribute('data-google-donut-chart');
                const chart = new google.visualization.PieChart(element);
                chart.draw(data, {
                    backgroundColor: 'transparent',
                    colors: Array.isArray(config.colors) && config.colors.length ? config.colors : rowColors,
                    chartArea: config.chartArea || { left: 6, top: 6, width: '88%', height: '88%' },
                    fontName: 'inherit',
                    height: Math.max(Number(config.height || 0), element.clientHeight || (isDonut ? 220 : 285)),
                    legend: config.legend || { position: isDonut ? 'none' : 'bottom', alignment: 'center', textStyle: { color: '#5c5148', fontSize: 11 } },
                    pieHole: isDonut ? Number(config.pieHole || 0.62) : Number(config.pieHole || 0),
                    pieSliceBorderColor: '#ffffff',
                    pieSliceText: config.pieSliceText || (isDonut ? 'none' : 'percentage'),
                    pieSliceTextStyle: { color: '#ffffff', fontSize: 12, bold: true },
                    tooltip: { textStyle: { fontSize: 13 }, trigger: 'focus' },
                    animation: { startup: true, duration: 650, easing: 'out' },
                });

                readyContainer?.classList.add('is-chart-ready');
            });
        }

        function showGoogleChartsError(message) {
            if (googleChartsReady) {
                return;
            }

            googlePieCharts.forEach((element) => {
                const container = chartReadyContainer(element);
                const fallback = container?.querySelector('.google-donut-fallback, .employee-google-chart-fallback');
                if (fallback) {
                    fallback.textContent = message;
                    fallback.classList.add('is-error');
                }
            });
        }

        function loadGoogleCharts() {
            if (googleChartsLoadStarted) {
                return;
            }
            googleChartsLoadStarted = true;

            if (window.google && google.charts) {
                google.charts.load('current', { packages: ['corechart'], language: 'ko' });
                google.charts.setOnLoadCallback(drawGooglePieCharts);
                return;
            }

            const existingLoader = document.querySelector('script[src*="www.gstatic.com/charts/loader.js"]');
            const loader = existingLoader || document.createElement('script');
            loader.src = 'https://www.gstatic.com/charts/loader.js';
            loader.async = true;
            loader.onload = () => {
                if (window.google && google.charts) {
                    google.charts.load('current', { packages: ['corechart'], language: 'ko' });
                    google.charts.setOnLoadCallback(drawGooglePieCharts);
                    return;
                }

                showGoogleChartsError('Google Charts 초기화에 실패했습니다.');
            };
            loader.onerror = () => {
                showGoogleChartsError('Google Charts를 불러오지 못했습니다. 네트워크 또는 CSP 설정을 확인하세요.');
            };

            if (!existingLoader) {
                document.head.appendChild(loader);
            }
        }

        loadGoogleCharts();
        window.setTimeout(() => {
            showGoogleChartsError('Google Charts 응답이 지연되고 있습니다. 새로고침하거나 외부 스크립트 접근을 확인하세요.');
        }, 8000);

        let chartResizeTimer = null;
        window.addEventListener('resize', () => {
            window.clearTimeout(chartResizeTimer);
            chartResizeTimer = window.setTimeout(drawGooglePieCharts, 160);
        });
    }
})();
