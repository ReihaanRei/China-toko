import React from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import pdfMake from 'pdfmake/build/pdfmake';
import pdfFonts from 'pdfmake/build/vfs_fonts'; 


export default function Laporan({ auth, monthlyReport }) {
  const generatePdf = () => {
    const tableBody = [
      [
        { text: 'Bulan', style: 'tableHeader' },
        { text: 'Barang Masuk', style: 'tableHeader' },
        { text: 'Barang Keluar', style: 'tableHeader' },
        { text: 'Pendapatan', style: 'tableHeader' },
      ],
    ];

    monthlyReport.forEach((row) => {
      tableBody.push([
        row.bulan,
        row.masuk.toString(),
        row.keluar.toString(),
        `Rp ${row.pendapatan.toLocaleString('id-ID')}`,
      ]);
    });

    const docDefinition = {
      content: [
        { text: 'Laporan Bulanan Inventory', style: 'header' },
        {
          style: 'tableExample',
          table: {
            widths: ['*', '*', '*', '*'],
            body: tableBody,
          },
          layout: {
            fillColor: (rowIndex) => (rowIndex % 2 === 0 ? '#CCCCCC' : null),
          },
        },
      ],
      styles: {
        header: {
          fontSize: 18,
          bold: true,
          marginBottom: 15,
        },
        tableExample: {
          margin: [0, 5, 0, 15],
        },
        tableHeader: {
          bold: true,
          fontSize: 13,
          color: 'black',
          fillColor: '#eeeeee',
          margin: [0, 5, 0, 5],
        },
      },
    };

    let fileName = 'laporan_bulanan_inventory.pdf';
    if (monthlyReport.length > 0) {
      const [year, month] = monthlyReport[0].bulan.split('-');
      fileName = `laporan_inventory_${year}_${month}.pdf`;
    }

    pdfMake.createPdf(docDefinition).download(fileName);
  };

  return (
    <AuthenticatedLayout
      user={auth.user}
      header={<h2 className="font-semibold text-xl text-gray-800">Laporan Bulanan Inventory</h2>}
    >
      <div className="p-6 max-w-4xl mx-auto bg-white rounded shadow">
        <table className="w-full border table-auto mb-4">
          <thead className="bg-gray-100">
            <tr>
              <th className="p-2 text-left">Bulan</th>
              <th className="p-2 text-left">Barang Masuk</th>
              <th className="p-2 text-left">Barang Keluar</th>
              <th className="p-2 text-left">Pendapatan</th>
            </tr>
          </thead>
          <tbody>
            {monthlyReport.length === 0 ? (
              <tr>
                <td colSpan="4" className="p-4 text-center text-gray-500">
                  Tidak ada data.
                </td>
              </tr>
            ) : (
              monthlyReport.map((row) => (
                <tr key={row.bulan} className="border-t">
                  <td className="p-2">{row.bulan}</td>
                  <td className="p-2">{row.masuk}</td>
                  <td className="p-2">{row.keluar}</td>
                  <td className="p-2">Rp {row.pendapatan.toLocaleString('id-ID')}</td>
                </tr>
              ))
            )}
          </tbody>
        </table>

        <button
          onClick={generatePdf}
          className="bg-blue-600 text-white px-4 py-2 rounded"
        >
          Download Laporan PDF
        </button>
      </div>
    </AuthenticatedLayout>
  );
}
