import { ComponentFixture, TestBed } from '@angular/core/testing';

import { DocoverviewComponent } from './docoverview.component';

describe('DocoverviewComponent', () => {
  let component: DocoverviewComponent;
  let fixture: ComponentFixture<DocoverviewComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ DocoverviewComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(DocoverviewComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
