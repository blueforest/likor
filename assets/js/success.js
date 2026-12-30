(() => {
  let receipt;
  try {
    receipt = JSON.parse(sessionStorage.getItem('likor:receipt'));
    sessionStorage.removeItem('likor:receipt');
  } catch {
    return;
  }
  if (!receipt?.id || receipt.path !== location.pathname || receipt.expires < Date.now()) return;
  const conversion = { event: 'likor_inquiry_success', transaction_id: receipt.id };
  (window.dataLayer ||= []).push(conversion);
  window.dispatchEvent(new CustomEvent('likor:inquiry-success', { detail: conversion }));
})();
