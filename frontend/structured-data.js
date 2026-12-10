/**
 * Structured Data (JSON-LD) for VigiRaiva
 * Add to pages for rich snippets in Google Search
 */

// Organization schema
const organizationSchema = {
  "@context": "https://schema.org",
  "@type": "GovernmentOrganization",
  "name": "VigiRaiva - Vigilância de Raiva Animal",
  "alternateName": "VigiRaiva Canoinhas",
  "url": "https://vigiraiva.canoinhas.sc.gov.br",
  "logo": "https://vigiraiva.canoinhas.sc.gov.br/assets/images/logo.png",
  "description": "Sistema de vigilância e notificação de raiva animal no município de Canoinhas, Santa Catarina.",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "Prefeitura Municipal de Canoinhas",
    "addressLocality": "Canoinhas",
    "addressRegion": "SC",
    "postalCode": "89460-000",
    "addressCountry": "BR"
  },
  "contactPoint": [
    {
      "@type": "ContactPoint",
      "telephone": "+55-47-3622-XXXX",
      "contactType": "customer service",
      "availableLanguage": "Portuguese",
      "areaServed": "BR"
    }
  ],
  "sameAs": [
    "https://www.canoinhas.sc.gov.br",
    "https://www.saude.sc.gov.br"
  ],
  "department": {
    "@type": "GovernmentOrganization",
    "name": "Vigilância Epidemiológica",
    "parentOrganization": {
      "@type": "GovernmentOrganization",
      "name": "Secretaria Municipal de Saúde de Canoinhas"
    }
  }
};

// WebSite schema with SearchAction
const webSiteSchema = {
  "@context": "https://schema.org",
  "@type": "WebSite",
  "name": "VigiRaiva - Canoinhas",
  "url": "https://vigiraiva.canoinhas.sc.gov.br",
  "description": "Sistema de vigilância e notificação de raiva animal para cidadãos e servidores públicos.",
  "inLanguage": "pt-BR",
  "potentialAction": {
    "@type": "SearchAction",
    "target": {
      "@type": "EntryPoint",
      "urlTemplate": "https://vigiraiva.canoinhas.sc.gov.br/ocorrencias.html?busca={search_term_string}"
    },
    "query-input": "required name=search_term_string"
  }
};

// WebApplication schema for the system
const webAppSchema = {
  "@context": "https://schema.org",
  "@type": "WebApplication",
  "name": "VigiRaiva",
  "alternateName": "Sistema de Vigilância de Raiva Animal",
  "url": "https://vigiraiva.canoinhas.sc.gov.br",
  "applicationCategory": "GovernmentApplication",
  "operatingSystem": "Web Browser",
  "offers": {
    "@type": "Offer",
    "price": "0",
    "priceCurrency": "BRL",
    "availability": "https://schema.org/InStock"
  },
  "description": "Sistema web para notificação, acompanhamento e gestão de ocorrências de raiva animal no município de Canoinhas/SC.",
  "featureList": [
    "Notificação pública de ocorrências",
    "Painel administrativo para servidores",
    "Mapas de calor de ocorrências",
    "Relatórios em PDF",
    "Gestão de animais e matilhas",
    "Alertas e encaminhamentos"
  ],
  "author": {
    "@type": "GovernmentOrganization",
    "name": "Prefeitura Municipal de Canoinhas"
  },
  "publisher": {
    "@type": "GovernmentOrganization",
    "name": "Secretaria Municipal de Saúde de Canoinhas"
  }
};

// Service schema for public occurrence submission
const occurrenceSubmissionService = {
  "@context": "https://schema.org",
  "@type": "GovernmentService",
  "name": "Notificação de Ocorrência de Raiva Animal",
  "description": "Serviço para cidadãos notificarem ocorrências de animais suspeitos de raiva (mordeduras, avistamentos, animais agressivos).",
  "serviceType": "Notificação de saúde pública",
  "provider": {
    "@type": "GovernmentOrganization",
    "name": "Vigilância Epidemiológica de Canoinhas",
    "parentOrganization": {
      "@type": "GovernmentOrganization",
      "name": "Secretaria Municipal de Saúde de Canoinhas"
    }
  },
  "areaServed": {
    "@type": "City",
    "name": "Canoinhas",
    "containedInPlace": {
      "@type": "State",
      "name": "Santa Catarina",
      "containedInPlace": {
        "@type": "Country",
        "name": "Brasil"
      }
    }
  },
  "availableChannel": {
    "@type": "ServiceChannel",
    "serviceUrl": "https://vigiraiva.canoinhas.sc.gov.br/ocorrencia.html",
    "servicePhone": "+55-47-3622-XXXX",
    "availableLanguage": "pt-BR",
    "processingTime": "Imediato",
    "providesService": {
      "@type": "GovernmentService",
      "name": "Notificação de Ocorrência"
    }
  },
  "audience": {
    "@type": "Audience",
    "name": "Cidadãos de Canoinhas",
    "geographicArea": {
      "@type": "City",
      "name": "Canoinhas"
    }
  }
};

// FAQ schema for common questions
const faqSchema = {
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    {
      "@type": "Question",
      "name": "Como notificar uma ocorrência de raiva animal?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Acesse https://vigiraiva.canoinhas.sc.gov.br/ocorrencia.html e preencha o formulário com local, tipo de ocorrência, fotos (opcional) e dados do animal. Não é necessário cadastro."
      }
    },
    {
      "@type": "Question",
      "name": "Quais tipos de ocorrências podem ser notificadas?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Mordeduras, arranhões, lambeduras, avistamentos de animais agressivos ou suspeitos de raiva, e animais em grupo (matilhas)."
      }
    },
    {
      "@type": "Question",
      "name": "O que acontece após a notificação?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "A ocorrência é recebida pela Vigilância Epidemiológica, que fará o acompanhamento, investigação e as medidas de controle necessárias. Você receberá um número de protocolo para acompanhamento."
      }
    },
    {
      "@type": "Question",
      "name": "Preciso me identificar para notificar?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "Não. A notificação pode ser anônima. Porém, fornecer seus dados de contato ajuda a equipe a entrar em contato se precisar de mais informações."
      }
    },
    {
      "@type": "Question",
      "name": "Como acessar o painel administrativo?",
      "acceptedAnswer": {
        "@type": "Answer",
        "text": "O painel administrativo (https://vigiraiva.canoinhas.sc.gov.br/login.html) é restrito a servidores autorizados da Vigilância Epidemiológica. Entre em contato com a Secretaria de Saúde para obter credenciais."
      }
    }
  ]
};

// Breadcrumb schema generator
function generateBreadcrumbSchema(breadcrumbs) {
  return {
    "@context": "https://schema.org",
    "@type": "BreadcrumbList",
    "itemListElement": breadcrumbs.map((item, index) => ({
      "@type": "ListItem",
      "position": index + 1,
      "name": item.name,
      "item": item.url
    }))
  };
}

// Function to inject structured data into page
function injectStructuredData(schema, id = 'structured-data') {
  // Remove existing
  const existing = document.getElementById(id);
  if (existing) existing.remove();

  // Create new script tag
  const script = document.createElement('script');
  script.id = id;
  script.type = 'application/ld+json';
  script.textContent = JSON.stringify(schema, null, 2);
  document.head.appendChild(script);
}

// Auto-inject based on page
document.addEventListener('DOMContentLoaded', () => {
  const path = window.location.pathname;

  // Always inject organization and website
  injectStructuredData(organizationSchema, 'org-schema');
  injectStructuredData(webSiteSchema, 'website-schema');
  injectStructuredData(webAppSchema, 'webapp-schema');

  // Page-specific schemas
  if (path === '/' || path === '/index.html') {
    injectStructuredData(occurrenceSubmissionService, 'service-schema');
    injectStructuredData(faqSchema, 'faq-schema');
  } else if (path === '/ocorrencia.html') {
    injectStructuredData(occurrenceSubmissionService, 'service-schema');
    injectStructuredData(faqSchema, 'faq-schema');
  } else if (path === '/login.html') {
    // Login page - minimal schema
    injectStructuredData({
      "@context": "https://schema.org",
      "@type": "WebPage",
      "name": "Acesso dos Servidores - VigiRaiva",
      "description": "Área restrita para servidores da Vigilância Epidemiológica acessarem o painel administrativo.",
      "isAccessibleForFree": false,
      "requiresSubscription": true
    }, 'page-schema');
  }
});

// Export for module usage
export { organizationSchema, webSiteSchema, webAppSchema, occurrenceSubmissionService, faqSchema, generateBreadcrumbSchema, injectStructuredData };